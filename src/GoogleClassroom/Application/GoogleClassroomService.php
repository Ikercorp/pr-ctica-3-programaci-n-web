<?php

namespace Core\GoogleClassroom\Application;

use Core\Task\Application\CreateTaskUseCase;
use Core\Task\Domain\TaskRepositoryInterface;

class GoogleClassroomService
{
    private $client;
    private $taskRepo;

    public function __construct(TaskRepositoryInterface $taskRepo)
    {
        $this->taskRepo = $taskRepo;
        $this->client = $this->createGoogleClient();
    }

    /**
     * Crea y configura el cliente de Google API.
     */
    private function createGoogleClient(): \Google_Client
    {
        $client = new \Google_Client();
        $client->setApplicationName('Gestión de Tareas - Google Classroom');
        $client->setScopes([
            \Google\Service\Classroom::CLASSROOM_COURSES_READONLY,
            \Google\Service\Classroom::CLASSROOM_COURSEWORK_ME_READONLY,
            \Google\Service\Classroom::CLASSROOM_STUDENT_SUBMISSIONS_ME_READONLY,
        ]);

        // Intentar cargar credentials.json si existe
        $credentialsPath = dirname(__DIR__, 3) . '/credentials.json';
        if (file_exists($credentialsPath)) {
            $client->setAuthConfig($credentialsPath);
        } else {
            // Usar variables de entorno si no hay archivo
            $client->setClientId($_ENV['GOOGLE_CLIENT_ID'] ?? '');
            $client->setClientSecret($_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
        }

        $client->setRedirectUri($_ENV['GOOGLE_REDIRECT_URI'] ?? 'http://localhost/api/google/callback');
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    /**
     * Obtiene la URL de autorización de Google OAuth2.
     */
    public function getAuthUrl(): string
    {
        return $this->client->createAuthUrl();
    }

    /**
     * Intercambia el código de autorización por un token de acceso.
     */
    public function handleCallback(string $code): array
    {
        $token = $this->client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \Exception('Error al obtener token: ' . $token['error_description'] ?? $token['error']);
        }

        // Guardar token en sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['google_token'] = $token;

        return $token;
    }

    /**
     * Verifica si el usuario tiene un token de Google válido.
     */
    public function isConnected(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['google_token'])) {
            return false;
        }

        $this->client->setAccessToken($_SESSION['google_token']);

        // Si el token expiró, intentar refrescarlo
        if ($this->client->isAccessTokenExpired()) {
            $refreshToken = $this->client->getRefreshToken();
            if ($refreshToken) {
                $newToken = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
                $_SESSION['google_token'] = $newToken;
                return true;
            }
            return false;
        }

        return true;
    }

    /**
     * Desconecta Google (elimina el token de la sesión).
     */
    public function disconnect(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['google_token']);
    }

    /**
     * Sincroniza las tareas de Google Classroom con las tareas locales.
     * Retorna un array con estadísticas de la sincronización.
     */
    public function syncCoursework(): array
    {
        if (!$this->isConnected()) {
            throw new \Exception('No estás conectado a Google Classroom. Autoriza primero.');
        }

        $this->client->setAccessToken($_SESSION['google_token']);
        $classroomService = new \Google\Service\Classroom($this->client);

        $stats = [
            'courses_found' => 0,
            'tasks_imported' => 0,
            'tasks_skipped' => 0,
            'tasks_deleted' => 0,
            'tasks_details' => [],
            'errors' => [],
        ];

        try {
            // 1. Obtener todos los cursos ACTIVOS del usuario
            $coursesResponse = $classroomService->courses->listCourses(['courseStates' => 'ACTIVE']);
            $courses = $coursesResponse->getCourses();

            if (empty($courses)) {
                $stats['errors'][] = 'No se encontraron cursos activos en Google Classroom.';
                return $stats;
            }

            $stats['courses_found'] = count($courses);

            foreach ($courses as $course) {
                try {
                    // 2. Obtener coursework (tareas) de cada curso
                    $courseworkResponse = $classroomService->courses_courseWork->listCoursesCourseWork(
                        $course->getId(),
                        ['orderBy' => 'dueDate desc']
                    );
                    $courseworkList = $courseworkResponse->getCourseWork();

                    if (empty($courseworkList)) {
                        continue;
                    }

                    foreach ($courseworkList as $coursework) {
                        try {
                            $googleId = $coursework->getId();
                            $dueDate = $coursework->getDueDate();
                            $isClassroomActive = true;
                            $skipReason = '';

                            // --- FILTRO A: FECHA VIGENTE ---
                            if ($dueDate) {
                                $year = $dueDate->getYear();
                                $month = $dueDate->getMonth();
                                $day = $dueDate->getDay();
                                
                                if ($year && $month && $day) {
                                    $taskDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                    $today = date('Y-m-d');
                                    
                                    // Solo 2026 en adelante (requisito del proyecto)
                                    if ($year < 2026) {
                                        $isClassroomActive = false;
                                        $skipReason = 'Antigua';
                                    }
                                    // Si ya venció, se ignora/elimina
                                    elseif ($taskDate < $today) {
                                        $isClassroomActive = false;
                                        $skipReason = 'Vencida';
                                    }
                                }
                            } else {
                                // Tareas sin fecha límite se ignoran
                                $isClassroomActive = false;
                                $skipReason = 'Sin fecha';
                            }

                            // --- FILTRO B: ESTADO DE ENTREGA (Sólo si sigue "activa" por fecha) ---
                            if ($isClassroomActive) {
                                $submissionsResponse = $classroomService->courses_courseWork_studentSubmissions->listCoursesCourseWorkStudentSubmissions(
                                    $course->getId(),
                                    $googleId,
                                    ['userId' => 'me']
                                );
                                $submissions = $submissionsResponse->getStudentSubmissions();
                                
                                if (!empty($submissions)) {
                                    $state = $submissions[0]->getState();
                                    // TURNED_IN: Entregada, RETURNED: Calificada/Devuelta
                                    if ($state === 'TURNED_IN' || $state === 'RETURNED') {
                                        $isClassroomActive = false;
                                        $skipReason = 'Completada/Calificada';
                                    }
                                }
                            }

                            // --- LÓGICA DE SINCRONIZACIÓN ---
                            $existingTask = $this->taskRepo->findByGoogleClassroomId($googleId);

                            if ($isClassroomActive) {
                                // Caso 1: Sigue activa en Classroom
                                if (!$existingTask) {
                                    // Importar nueva
                                    $taskData = $this->transformCourseworkToTask($coursework, $course, 'pendiente');
                                    $createUseCase = new CreateTaskUseCase($this->taskRepo);
                                    $createUseCase->execute($taskData);
                                    
                                    $stats['tasks_imported']++;
                                    $stats['tasks_details'][] = "IMPORTADA: {$coursework->getTitle()}";
                                } else {
                                    // Ya existe localmente, se mantiene
                                    $stats['tasks_skipped']++;
                                }
                            } else {
                                // Caso 2: Ya NO está activa en Classroom (Vencida o Completada)
                                if ($existingTask) {
                                    // Si existe localmente pero en Classroom ya se "cerró", ELIMINAR localmente
                                    $this->taskRepo->delete($existingTask->getId());
                                    $stats['tasks_deleted']++;
                                    $stats['tasks_details'][] = "ELIMINADA (en Classroom está $skipReason): {$coursework->getTitle()}";
                                } else {
                                    $stats['tasks_skipped']++;
                                }
                            }

                        } catch (\Exception $e) {
                            $stats['errors'][] = "Error en tarea '{$coursework->getTitle()}': " . $e->getMessage();
                        }
                    }
                } catch (\Exception $e) {
                    $stats['errors'][] = "Error en curso '{$course->getName()}': " . $e->getMessage();
                }
            }
        } catch (\Exception $e) {
            $stats['errors'][] = 'Error al obtener cursos: ' . $e->getMessage();
        }

        return $stats;
    }

    /**
     * Elimina todas las tareas locales que fueron importadas de Google Classroom.
     */
    public function unsyncCoursework(): int
    {
        return $this->taskRepo->removeAllGoogleTasks();
    }

    /**
     * Transforma un objeto CourseWork de Google Classroom al formato de tarea local.
     */
    private function transformCourseworkToTask($coursework, $course, $estado = 'pendiente'): array
    {
        // Extraer fecha de entrega
        $dueDate = $coursework->getDueDate();
        $dueTime = $coursework->getDueTime();

        $fechaEntrega = date('Y-m-d'); // Default: hoy
        $horaEntrega = '23:59';

        if ($dueDate) {
            $fechaEntrega = sprintf(
                '%04d-%02d-%02d',
                $dueDate->getYear(),
                $dueDate->getMonth(),
                $dueDate->getDay()
            );
        }

        if ($dueTime) {
            $hours = $dueTime->getHours() ?? 23;
            $minutes = $dueTime->getMinutes() ?? 59;
            $horaEntrega = sprintf('%02d:%02d', $hours, $minutes);
        }

        // Construir descripción con info del curso
        $descripcion = '';
        if ($coursework->getDescription()) {
            $descripcion = $coursework->getDescription();
        }
        $descripcion .= "\n\n📚 Curso: " . $course->getName();
        if ($coursework->getAlternateLink()) {
            $descripcion .= "\n🔗 Ver en Classroom: " . $coursework->getAlternateLink();
        }

        return [
            'titulo' => $coursework->getTitle(),
            'descripcion' => trim($descripcion),
            'fecha_entrega' => $fechaEntrega,
            'hora_entrega' => $horaEntrega,
            'estado' => $estado,
            'google_classroom_id' => $coursework->getId(),
            'google_course_id' => $course->getId(),
            'google_course_name' => $course->getName(),
        ];
    }

    /**
     * Obtiene la lista de cursos del usuario para mostrar en la UI.
     */
    public function listCourses(): array
    {
        if (!$this->isConnected()) {
            throw new \Exception('No estás conectado a Google Classroom.');
        }

        $this->client->setAccessToken($_SESSION['google_token']);
        $classroomService = new \Google\Service\Classroom($this->client);

        $courses = [];
        $coursesResponse = $classroomService->courses->listCourses(['courseStates' => 'ACTIVE']);

        foreach ($coursesResponse->getCourses() as $course) {
            $courses[] = [
                'id' => $course->getId(),
                'name' => $course->getName(),
                'section' => $course->getSection(),
                'description' => $course->getDescriptionHeading(),
            ];
        }

        return $courses;
    }
}
