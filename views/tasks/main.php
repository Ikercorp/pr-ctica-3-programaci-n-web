<?php
/**
 * Vista: Listado de Tareas
 * URL: /tasks
 * 
 * Muestra todas las tareas con sus prioridades calculadas automáticamente.
 * Las prioridades se recalculan cada vez que se carga esta página.
 * Requiere autenticación JWT.
 */

// Cargar las dependencias necesarias
use Core\Task\Infrastructure\Persistence\EloquentTaskRepository;
use Core\Task\Application\ListTasksUseCase;

$repo = new EloquentTaskRepository();
$useCase = new ListTasksUseCase($repo);
$tasks = $useCase->execute();

// Sort tasks by priority (Highest priority = least days remaining)
usort($tasks, function($a, $b) {
    // Primero ordenar por estado (Pendientes primero, completadas al final)
    $estadoA = $a->getEstado() === 'completada' ? 1 : 0;
    $estadoB = $b->getEstado() === 'completada' ? 1 : 0;
    if ($estadoA !== $estadoB) {
        return $estadoA <=> $estadoB;
    }
    
    // Luego ordenar por prioridad (Crítica -> Alta -> Media -> Baja)
    return $a->getDiasRestantes() <=> $b->getDiasRestantes();
});

// Función para obtener la clase de badge según la prioridad
function getPriorityBadgeClass($nombre) {
    switch ($nombre) {
        case 'Baja':     return 'bg-success';
        case 'Media':    return 'bg-warning text-dark';
        case 'Alta':     return 'bg-orange';
        case 'Crítica':  return 'bg-danger';
        default:         return 'bg-secondary';
    }
}

function getEstadoBadgeClass($estado) {
    switch ($estado) {
        case 'pendiente':   return 'bg-secondary';
        case 'en_progreso': return 'bg-info text-dark';
        case 'completada':  return 'bg-success';
        default:            return 'bg-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tareas - Prioridades Dinámicas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/tasks.css">
</head>
<body>
    <!-- Loading/Auth Check -->
    <div id="loading" style="position:fixed;top:0;left:0;width:100%;height:100%;background:#f5f7fa;display:flex;justify-content:center;align-items:center;z-index:9999;">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted">Verificando sesión...</p>
        </div>
    </div>

    <div id="mainContent" style="display:none;">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark-custom">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center" href="/">
                    <i class="bi bi-check2-square me-2"></i>
                    <span>Gestión de Tareas</span>
                </a>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="/">
                        <i class="bi bi-house-door me-1"></i> Inicio
                    </a>
                    <a class="nav-link active" href="/tasks">
                        <i class="bi bi-list-task me-1"></i> Tareas
                    </a>
                    <a class="nav-link" href="/dashboard">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <span class="nav-link text-light" id="navUserName">
                        <i class="bi bi-person-circle me-1"></i> <span id="userNameNav">Usuario</span>
                    </span>
                    <a class="nav-link" href="#" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Salir
                    </a>
                </div>
            </div>
        </nav>

        <div class="container py-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="page-title mb-1">
                        <i class="bi bi-kanban me-2"></i>Mis Tareas
                    </h1>
                    <p class="text-muted mb-0">Las prioridades se calculan automáticamente según la fecha de entrega</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="/tasks/create" class="btn btn-primary-custom btn-lg">
                        <i class="bi bi-plus-circle me-2"></i>Nueva Tarea
                    </a>
                </div>
            </div>

            <!-- Google Classroom Integration Panel -->
            <div class="card border-0 shadow-sm mb-4" id="googleClassroomPanel">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/19/Google_Classroom_Logo.svg/64px-Google_Classroom_Logo.svg.png" 
                             alt="Google Classroom" width="32" height="32" class="me-3">
                        <div>
                            <h6 class="mb-0 fw-semibold">Google Classroom</h6>
                            <small class="text-muted" id="gcStatusText">Conecta para importar tareas automáticamente</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2" id="gcActions">
                        <?php
                            $basePath = str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']);
                        ?>
                        <a href="<?= $basePath ?>/api/google/auth" class="btn btn-outline-primary btn-sm" id="gcConnectBtn">
                            <i class="bi bi-google me-1"></i>Conectar
                        </a>
                        <button class="btn btn-success btn-sm d-none" id="gcSyncBtn" onclick="syncGoogleClassroom()">
                            <i class="bi bi-arrow-repeat me-1"></i>Sincronizar
                        </button>
                        <button class="btn btn-outline-warning btn-sm d-none" id="gcUnsyncBtn" onclick="unsyncGoogleClassroom()">
                            <i class="bi bi-eraser me-1"></i>Eliminar Importadas
                        </button>
                        <button class="btn btn-outline-danger btn-sm d-none" id="gcDisconnectBtn" onclick="disconnectGoogle()">
                            <i class="bi bi-x-circle me-1"></i>Desconectar
                        </button>
                    </div>
                </div>
                <!-- Sync progress bar -->
                <div class="progress d-none" id="gcProgress" style="height: 3px; border-radius: 0 0 0.375rem 0.375rem;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 100%"></div>
                </div>
            </div>

            <!-- Priority Legend -->
            <div class="priority-legend mb-4">
                <span class="legend-item"><span class="badge bg-success">🟢 Baja</span> &gt; 7 días</span>
                <span class="legend-item"><span class="badge bg-warning text-dark">🟡 Media</span> 4-7 días</span>
                <span class="legend-item"><span class="badge bg-orange">🟠 Alta</span> 1-3 días</span>
                <span class="legend-item"><span class="badge bg-danger">🔴 Crítica</span> ≤ 0 días</span>
            </div>

            <!-- Alert for messages -->
            <div id="alertContainer"></div>

            <?php if (empty($tasks)): ?>
                <!-- Empty State -->
                <div class="empty-state text-center py-5">
                    <i class="bi bi-clipboard2-check display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No hay tareas registradas</h3>
                    <p class="text-muted">Crea tu primera tarea para comenzar a gestionar tus prioridades.</p>
                    <a href="/tasks/create" class="btn btn-primary-custom">
                        <i class="bi bi-plus-circle me-2"></i>Crear Primera Tarea
                    </a>
                </div>
            <?php else: ?>
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <?php
                        $totalTasks = count($tasks);
                        $criticas = 0; $altas = 0; $medias = 0; $bajas = 0;
                        foreach ($tasks as $t) {
                            $pn = $t->getPriorityNombre();
                            if ($pn === 'Crítica') $criticas++;
                            elseif ($pn === 'Alta') $altas++;
                            elseif ($pn === 'Media') $medias++;
                            else $bajas++;
                        }
                    ?>
                    <div class="col-6 col-md-3">
                        <div class="stat-card stat-total">
                            <div class="stat-number"><?= $totalTasks ?></div>
                            <div class="stat-label">Total</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card stat-critica">
                            <div class="stat-number"><?= $criticas ?></div>
                            <div class="stat-label">Críticas</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card stat-alta">
                            <div class="stat-number"><?= $altas ?></div>
                            <div class="stat-label">Altas</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card stat-baja">
                            <div class="stat-number"><?= $bajas + $medias ?></div>
                            <div class="stat-label">Media/Baja</div>
                        </div>
                    </div>
                </div>

                <!-- Tasks Table -->
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Descripción</th>
                                        <th>Fecha Entrega</th>
                                        <th>Hora Entrega</th>
                                        <th class="text-center">Días Restantes</th>
                                        <th class="text-center">Prioridad</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-center pe-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                        <?php
                                            $diasRestantes = $task->getDiasRestantes();
                                            $priorityNombre = $task->getPriorityNombre();
                                            $badgeClass = getPriorityBadgeClass($priorityNombre);
                                            $estadoClass = getEstadoBadgeClass($task->getEstado());
                                            $diasDisplay = $diasRestantes <= 0 
                                                ? '<span class="text-danger fw-bold">Vencida (' . $diasRestantes . ')</span>'
                                                : '<span class="fw-semibold">' . $diasRestantes . ' días</span>';
                                            
                                            // Formatear hora de entrega
                                            $horaEntrega = $task->getHoraEntrega();
                                            if ($horaEntrega) {
                                                $horaFormateada = date('h:i A', strtotime($horaEntrega));
                                            } else {
                                                $horaFormateada = '11:59 PM';
                                            }
                                        ?>
                                        <tr class="task-row" data-task-id="<?= $task->getId() ?>">
                                            <td class="ps-4 fw-semibold">
                                                <?= htmlspecialchars($task->getTitulo()) ?>
                                                <?php if ($task->getGoogleClassroomId()): ?>
                                                    <span class="badge bg-info text-white ms-1" style="font-size: 0.65em; vertical-align: middle;" title="Importada de Google Classroom: <?= htmlspecialchars($task->getGoogleCourseName() ?? '') ?>">
                                                        <i class="bi bi-google"></i> Classroom
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted small"><?= htmlspecialchars($task->getDescripcion() ?: '—') ?></td>
                                            <td>
                                                <i class="bi bi-calendar-event me-1"></i>
                                                <?= date('d/m/Y', strtotime($task->getFechaEntrega())) ?>
                                            </td>
                                            <td>
                                                <i class="bi bi-clock me-1"></i>
                                                <?= $horaFormateada ?>
                                            </td>
                                            <td class="text-center"><?= $diasDisplay ?></td>
                                            <td class="text-center">
                                                <span class="badge <?= $badgeClass ?> priority-badge">
                                                    <?= htmlspecialchars($priorityNombre) ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge <?= $estadoClass ?>">
                                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $task->getEstado()))) ?>
                                                </span>
                                            </td>
                                            <td class="text-center pe-4">
                                                <a class="btn btn-sm btn-outline-primary me-1" 
                                                        href="/tasks/edit?id=<?= $task->getId() ?>"
                                                        title="Editar tarea">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-success me-1 btn-complete" 
                                                        data-id="<?= $task->getId() ?>"
                                                        title="Marcar como completada"
                                                        <?= $task->getEstado() === 'completada' ? 'disabled' : '' ?>>
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger btn-delete" 
                                                        data-id="<?= $task->getId() ?>"
                                                        title="Eliminar tarea">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <footer class="footer mt-5">
            <div class="container text-center py-3">
                <p class="text-muted mb-0">
                    <small>Gestión de Tareas y Prioridades Dinámicas — Práctica 3 — Programación Web — UACAM</small>
                </p>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/public/js/auth.js"></script>
    <script src="/public/js/tasks.js"></script>
    <script src="/public/js/google-classroom.js"></script>
</body>
</html>
