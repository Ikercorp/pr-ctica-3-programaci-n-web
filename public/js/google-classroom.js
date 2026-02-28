/**
 * Google Classroom Integration - Frontend Logic
 * Maneja la conexión, sincronización y desconexión de Google Classroom.
 */

document.addEventListener('DOMContentLoaded', function () {
    checkGoogleStatus();
    checkGoogleConnectedParam();
});

/**
 * Verifica si el usuario ya está conectado a Google Classroom.
 */
function checkGoogleStatus() {
    fetch('/api/google/status')
        .then(res => res.json())
        .then(data => {
            updateGoogleUI(data.connected);
        })
        .catch(() => {
            updateGoogleUI(false);
        });
}

/**
 * Revisa si se acaba de conectar (redirigido desde callback).
 */
function checkGoogleConnectedParam() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('google_connected') === '1') {
        showAlert('success', '✅ Google Classroom conectado exitosamente. Pulsa "Sincronizar" para importar tus tareas.');
        // Limpiar el parámetro de la URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
}

/**
 * Actualiza la UI según el estado de conexión.
 */
function updateGoogleUI(connected) {
    const connectBtn = document.getElementById('gcConnectBtn');
    const syncBtn = document.getElementById('gcSyncBtn');
    const unsyncBtn = document.getElementById('gcUnsyncBtn');
    const disconnectBtn = document.getElementById('gcDisconnectBtn');
    const statusText = document.getElementById('gcStatusText');

    if (!connectBtn) return;

    if (connected) {
        connectBtn.classList.add('d-none');
        syncBtn.classList.remove('d-none');
        if (unsyncBtn) unsyncBtn.classList.remove('d-none');
        disconnectBtn.classList.remove('d-none');
        statusText.textContent = '✅ Conectado — Listo para sincronizar tareas';
        statusText.classList.remove('text-muted');
        statusText.classList.add('text-success');
    } else {
        connectBtn.classList.remove('d-none');
        syncBtn.classList.add('d-none');
        if (unsyncBtn) unsyncBtn.classList.add('d-none');
        disconnectBtn.classList.add('d-none');
        statusText.textContent = 'Conecta para importar tareas automáticamente';
        statusText.classList.add('text-muted');
        statusText.classList.remove('text-success');
    }
}

/**
 * Sincroniza las tareas de Google Classroom.
 */
function syncGoogleClassroom() {
    const syncBtn = document.getElementById('gcSyncBtn');
    const progress = document.getElementById('gcProgress');

    // Deshabilitar botón y mostrar progreso
    syncBtn.disabled = true;
    syncBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Sincronizando...';
    progress.classList.remove('d-none');

    fetch('/api/google/sync', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    })
        .then(res => res.json())
        .then(data => {
            progress.classList.add('d-none');
            syncBtn.disabled = false;
            syncBtn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Sincronizar';

            if (data.success) {
                let msg = data.message;

                // Mostrar detalles de tareas importadas
                if (data.data && data.data.tasks_details && data.data.tasks_details.length > 0) {
                    msg += '<br><br><strong>Tareas importadas:</strong><ul>';
                    data.data.tasks_details.forEach(task => {
                        msg += `<li><strong>${task.titulo}</strong> — ${task.curso} (entrega: ${task.fecha_entrega})</li>`;
                    });
                    msg += '</ul>';
                }

                // Mostrar errores si los hay
                if (data.data && data.data.errors && data.data.errors.length > 0) {
                    msg += '<br><strong>Avisos:</strong><ul>';
                    data.data.errors.forEach(err => {
                        msg += `<li class="text-warning">${err}</li>`;
                    });
                    msg += '</ul>';
                }

                showAlert('success', msg);

                // Recargar la página si hubo cambios para ver los resultados
                if (data.data && (data.data.tasks_imported > 0 || data.data.tasks_deleted > 0)) {
                    setTimeout(() => location.reload(), 2500);
                }
            } else {
                showAlert('danger', '❌ ' + (data.error || 'Error desconocido durante la sincronización.'));
            }
        })
        .catch(err => {
            progress.classList.add('d-none');
            syncBtn.disabled = false;
            syncBtn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Sincronizar';
            showAlert('danger', '❌ Error de conexión: ' + err.message);
        });
}

/**
 * Elimina las tareas importadas de Google Classroom.
 */
function unsyncGoogleClassroom() {
    if (!confirm('¿Estás seguro de que deseas eliminar todas las tareas importadas de Google Classroom?')) {
        return;
    }

    const unsyncBtn = document.getElementById('gcUnsyncBtn');
    const progress = document.getElementById('gcProgress');

    unsyncBtn.disabled = true;
    unsyncBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Eliminando...';
    progress.classList.remove('d-none');

    fetch('/api/google/unsync', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            progress.classList.add('d-none');
            unsyncBtn.disabled = false;
            unsyncBtn.innerHTML = '<i class="bi bi-eraser me-1"></i>Eliminar Importadas';

            if (data.success) {
                showAlert('success', '✅ ' + data.message);
                if (data.deleted_count > 0) {
                    setTimeout(() => location.reload(), 2000);
                }
            } else {
                showAlert('danger', '❌ ' + (data.error || 'Error desconocido.'));
            }
        })
        .catch(err => {
            progress.classList.add('d-none');
            unsyncBtn.disabled = false;
            unsyncBtn.innerHTML = '<i class="bi bi-eraser me-1"></i>Eliminar Importadas';
            showAlert('danger', '❌ Error de conexión: ' + err.message);
        });
}

/**
 * Desconecta Google Classroom.
 */
function disconnectGoogle() {
    if (!confirm('¿Estás seguro de que deseas desconectar Google Classroom? Se eliminarán todas las tareas importadas de tu lista.')) {
        return;
    }

    fetch('/api/google/disconnect', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateGoogleUI(false);
                showAlert('info', '🔓 Google Classroom desconectado. Las tareas importadas han sido eliminadas.');
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch(err => {
            showAlert('danger', '❌ Error al desconectar: ' + err.message);
        });
}

/**
 * Muestra una alerta en el contenedor de alertas.
 */
function showAlert(type, message) {
    const container = document.getElementById('alertContainer');
    if (!container) return;

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    container.prepend(alert);

    // Auto-cerrar después de 8 segundos
    setTimeout(() => {
        if (alert.parentNode) {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 300);
        }
    }, 8000);
}
