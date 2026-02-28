<?php
/**
 * Vista: Editar Tarea
 * URL: /tasks/edit?id={id}
 * Requiere autenticación JWT.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Tarea - Gestión de Tareas</title>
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
                    <a class="nav-link" href="/tasks">
                        <i class="bi bi-list-task me-1"></i> Tareas
                    </a>
                    <a class="nav-link" href="/dashboard">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <span class="nav-link text-light">
                        <i class="bi bi-person-circle me-1"></i> <span id="userNameNav">Usuario</span>
                    </span>
                    <a class="nav-link" href="#" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Salir
                    </a>
                </div>
            </div>
        </nav>

        <div class="container py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Header -->
                    <div class="mb-4">
                        <a href="/tasks" class="btn btn-outline-secondary mb-3">
                            <i class="bi bi-arrow-left me-2"></i>Volver al Listado
                        </a>
                        <h1 class="page-title">
                            <i class="bi bi-pencil-square me-2"></i>Editar Tarea
                        </h1>
                        <p class="text-muted">La prioridad se recalculará automáticamente al cambiar la fecha de entrega.</p>
                    </div>

                    <!-- Alert Container -->
                    <div id="alertContainer"></div>

                    <!-- Priority Preview -->
                    <div class="card shadow-sm border-0 mb-4" id="priorityPreview" style="display:none;">
                        <div class="card-body d-flex align-items-center">
                            <i class="bi bi-lightning-charge-fill me-3 fs-4" id="previewIcon"></i>
                            <div>
                                <div class="fw-semibold">Prioridad calculada: <span id="previewPriority" class="badge"></span></div>
                                <small class="text-muted"><span id="previewDays"></span> días restantes</small>
                            </div>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <form id="editTaskForm">
                                <!-- Título -->
                                <div class="mb-4">
                                    <label for="titulo" class="form-label fw-semibold">
                                        <i class="bi bi-type me-1"></i> Título <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control form-control-lg" id="titulo" name="titulo" 
                                           placeholder="Ej: Entregar proyecto de Programación Web"
                                           required maxlength="255">
                                </div>

                                <!-- Descripción -->
                                <div class="mb-4">
                                    <label for="descripcion" class="form-label fw-semibold">
                                        <i class="bi bi-text-paragraph me-1"></i> Descripción
                                    </label>
                                    <textarea class="form-control" id="descripcion" name="descripcion" 
                                              rows="4" placeholder="Describe brevemente la tarea..."></textarea>
                                </div>

                                <!-- Fecha y Hora de Entrega -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label for="fecha_entrega" class="form-label fw-semibold">
                                            <i class="bi bi-calendar-event me-1"></i> Fecha de Entrega <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" class="form-control form-control-lg" id="fecha_entrega" name="fecha_entrega" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="hora_entrega" class="form-label fw-semibold">
                                            <i class="bi bi-clock me-1"></i> Hora de Entrega
                                        </label>
                                        <input type="time" class="form-control form-control-lg" id="hora_entrega" name="hora_entrega" value="23:59">
                                    </div>
                                </div>

                                <!-- Estado -->
                                <div class="mb-4">
                                    <label for="estado" class="form-label fw-semibold">
                                        <i class="bi bi-flag me-1"></i> Estado
                                    </label>
                                    <select class="form-select form-select-lg" id="estado" name="estado">
                                        <option value="pendiente">Pendiente</option>
                                        <option value="en_progreso">En Progreso</option>
                                        <option value="completada">Completada</option>
                                    </select>
                                </div>

                                <div class="form-text mb-4">
                                    La prioridad se calculará automáticamente:
                                    <strong class="text-success">Baja</strong> (&gt;7 días), 
                                    <strong class="text-warning">Media</strong> (4-7 días), 
                                    <strong style="color: #fd7e14;">Alta</strong> (1-3 días), 
                                    <strong class="text-danger">Crítica</strong> (≤0 días)
                                </div>

                                <!-- Submit -->
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary-custom btn-lg" id="submitBtn">
                                        <i class="bi bi-check-lg me-2"></i>Guardar Cambios
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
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
    <script src="/public/js/edit-task.js"></script>
</body>
</html>
