<?php

namespace Core\GoogleClassroom\Infrastructure\Http\Controllers;

use App\Framework\Request;
use Core\GoogleClassroom\Application\GoogleClassroomService;
use Core\Task\Infrastructure\Persistence\EloquentTaskRepository;

class GoogleClassroomController
{
    private $service;

    public function __construct()
    {
        $repo = new EloquentTaskRepository();
        $this->service = new GoogleClassroomService($repo);
    }

    /**
     * GET /api/google/auth — Redirige al flujo OAuth2 de Google.
     */
    public function auth()
    {
        $authUrl = $this->service->getAuthUrl();
        header('Location: ' . $authUrl);
        exit;
    }

    /**
     * GET /api/google/callback — Recibe el código de autorización de Google.
     */
    public function callback(Request $request)
    {
        $code = $_GET['code'] ?? null;

        if (!$code) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Código de autorización no recibido.']);
            return;
        }

        try {
            $this->service->handleCallback($code);

            // Redirigir a la vista de tareas con mensaje de éxito
            header('Location: /tasks?google_connected=1');
            exit;
        } catch (\Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/google/sync — Sincroniza tareas de Google Classroom.
     */
    public function sync(Request $request)
    {
        header('Content-Type: application/json');

        try {
            $stats = $this->service->syncCoursework();

            echo json_encode([
                'success' => true,
                'message' => "Sincronización completada: {$stats['tasks_imported']} importadas, {$stats['tasks_deleted']} eliminadas (ya no vigentes), {$stats['tasks_skipped']} omitidas.",
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * POST /api/google/unsync — Elimina las tareas previamente importadas de Google Classroom.
     */
    public function unsync(Request $request)
    {
        header('Content-Type: application/json');

        try {
            $deletedCount = $this->service->unsyncCoursework();

            echo json_encode([
                'success' => true,
                'message' => "Se han eliminado {$deletedCount} tareas de Google Classroom.",
                'deleted_count' => $deletedCount,
            ]);
        } catch (\Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * GET /api/google/status — Verifica si el usuario está conectado a Google.
     */
    public function status()
    {
        header('Content-Type: application/json');

        echo json_encode([
            'connected' => $this->service->isConnected(),
        ]);
    }

    /**
     * GET /api/google/courses — Lista los cursos del usuario.
     */
    public function courses()
    {
        header('Content-Type: application/json');

        try {
            $courses = $this->service->listCourses();
            echo json_encode(['data' => $courses]);
        } catch (\Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/google/disconnect — Desconecta Google Classroom y elimina las tareas importadas.
     */
    public function disconnect()
    {
        // 1. Desincronizar (eliminar tareas)
        $deletedCount = $this->service->unsyncCoursework();

        // 2. Desconectar (borrar token)
        $this->service->disconnect();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => "Google Classroom desconectado exitosamente. Se eliminaron {$deletedCount} tareas importadas.",
        ]);
    }
}
