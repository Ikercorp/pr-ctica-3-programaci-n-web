<?php
/**
 * Página Principal - Landing Page
 * Gestión de Tareas con Prioridades Dinámicas
 */

// Cargar tareas para la vista previa
use Core\Task\Infrastructure\Persistence\EloquentTaskRepository;
use Core\Task\Application\ListTasksUseCase;

$repo = new EloquentTaskRepository();
$useCase = new ListTasksUseCase($repo);
$tasks = $useCase->execute();

// Tomar solo las primeras 5 para vista previa
$previewTasks = array_slice($tasks, 0, 5);

function getLandingPriorityBadge($nombre) {
    switch ($nombre) {
        case 'Baja':     return '<span class="badge badge-baja px-2 py-1">Baja</span>';
        case 'Media':    return '<span class="badge badge-media px-2 py-1">Media</span>';
        case 'Alta':     return '<span class="badge badge-alta px-2 py-1">Alta</span>';
        case 'Crítica':  return '<span class="badge badge-critica px-2 py-1">Crítica</span>';
        default:         return '<span class="badge bg-secondary px-2 py-1">—</span>';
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
    <link rel="stylesheet" href="/public/css/main.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/">
                <i class="bi bi-check2-square me-2"></i>
                <span>Gestión de Tareas</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link active" href="/">
                    <i class="bi bi-house-door me-1"></i> Inicio
                </a>
                <a class="nav-link" href="/tasks">
                    <i class="bi bi-list-task me-1"></i> Tareas
                </a>
                <a class="nav-link" href="/dashboard">
                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                </a>
                <a class="nav-link" href="/auth/login">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>
                <i class="bi bi-check2-square me-2"></i><br>
                <span>Gestión de Tareas</span>
            </h1>
            <p>
            </p>
            <div class="d-flex justify-content-center gap-3 mt-4">
                <a href="/tasks" class="btn btn-primary-custom">
                    <i class="bi bi-kanban me-2"></i>Ver Mis Tareas
                </a>
                <a href="/tasks/create" class="btn btn-outline-custom">
                    <i class="bi bi-plus-circle me-2"></i>Nueva Tarea
                </a>
            </div>
        </div>
    </section>

    <!-- Task Preview Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="section-title"><i class="bi bi-eye me-2"></i>Vista Previa</h2>
                <p class="section-subtitle">Últimas tareas registradas</p>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php if (empty($previewTasks)): ?>
                        <div class="empty-preview">
                            <i class="bi bi-clipboard2-check display-3 text-muted"></i>
                            <h4 class="mt-3" style="color: #94a3b8;">No hay tareas registradas</h4>
                            <p class="text-muted">Crea tu primera tarea para verla aquí.</p>
                            <a href="/tasks/create" class="btn btn-primary-custom mt-2">
                                <i class="bi bi-plus-circle me-2"></i>Crear Tarea
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="preview-table">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Fecha Entrega</th>
                                        <th class="text-center">Días Restantes</th>
                                        <th class="text-center">Prioridad</th>
                                        <th class="text-center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($previewTasks as $task): ?>
                                        <?php
                                            $dias = $task->getDiasRestantes();
                                            $prioridadNombre = $task->getPriorityNombre();
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($task->getTitulo()) ?></td>
                                            <td>
                                                <i class="bi bi-calendar-event me-1"></i>
                                                <?= date('d/m/Y', strtotime($task->getFechaEntrega())) ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($dias <= 0): ?>
                                                    <span class="text-vencida">Vencida (<?= $dias ?>)</span>
                                                <?php else: ?>
                                                    <span class="fw-semibold"><?= $dias ?> días</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center"><?= getLandingPriorityBadge($prioridadNombre) ?></td>
                                            <td class="text-center">
                                                <span class="badge <?= $task->getEstado() === 'completada' ? 'bg-success' : ($task->getEstado() === 'en_progreso' ? 'bg-info text-dark' : 'bg-secondary') ?>">
                                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $task->getEstado()))) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($tasks) > 5): ?>
                            <div class="text-center mt-3">
                                <a href="/tasks" class="btn btn-outline-custom">
                                    <i class="bi bi-arrow-right me-1"></i>Ver todas las tareas (<?= count($tasks) ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center py-4">
            <p class="mb-0">
                <small>Gestión de Tareas y Prioridades Dinámicas — Práctica 3 — Programación Web — UACAM</small>
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
