/**
 * Edit Task — Form logic for /tasks/edit
 * 
 * Handles loading task data, priority preview, and form submission via API.
 * Requires auth.js to be loaded first (handles authentication).
 */

document.addEventListener('DOMContentLoaded', async function () {
    const alertContainer = document.getElementById('alertContainer');
    const fechaInput = document.getElementById('fecha_entrega');
    const previewCard = document.getElementById('priorityPreview');
    const previewPriority = document.getElementById('previewPriority');
    const previewDays = document.getElementById('previewDays');
    const previewIcon = document.getElementById('previewIcon');

    function showAlert(type, message) {
        alertContainer.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}-fill me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }

    // Get task ID from URL
    const urlParams = new URLSearchParams(window.location.search);
    const taskId = urlParams.get('id');

    if (!taskId) {
        showAlert('danger', 'No se especificó el ID de la tarea.');
        return;
    }

    // Priority Preview
    function updatePriorityPreview() {
        const fechaValue = document.getElementById('fecha_entrega').value;
        if (!fechaValue) return;

        const fecha = new Date(fechaValue + 'T00:00:00');
        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);
        const diff = Math.ceil((fecha - hoy) / (1000 * 60 * 60 * 24));

        previewCard.style.display = 'block';
        previewDays.textContent = diff;

        if (diff <= 0) {
            previewPriority.className = 'badge bg-danger';
            previewPriority.textContent = '🔴 Crítica';
            previewIcon.className = 'bi bi-exclamation-triangle-fill me-3 fs-4 text-danger';
            previewCard.className = 'card shadow-sm border-danger mb-4';
        } else if (diff <= 3) {
            previewPriority.className = 'badge bg-orange';
            previewPriority.textContent = '🟠 Alta';
            previewIcon.className = 'bi bi-exclamation-circle-fill me-3 fs-4 text-orange';
            previewCard.className = 'card shadow-sm border-warning mb-4';
        } else if (diff <= 7) {
            previewPriority.className = 'badge bg-warning text-dark';
            previewPriority.textContent = '🟡 Media';
            previewIcon.className = 'bi bi-info-circle-fill me-3 fs-4 text-warning';
            previewCard.className = 'card shadow-sm border-warning mb-4';
        } else {
            previewPriority.className = 'badge bg-success';
            previewPriority.textContent = '🟢 Baja';
            previewIcon.className = 'bi bi-check-circle-fill me-3 fs-4 text-success';
            previewCard.className = 'card shadow-sm border-success mb-4';
        }
    }

    fechaInput.addEventListener('change', updatePriorityPreview);

    // Load task data from API
    try {
        const taskResponse = await fetch(`/api/tasks/${taskId}`, {
            headers: { 'Content-Type': 'application/json' }
        });

        if (!taskResponse.ok) {
            showAlert('danger', 'No se encontró la tarea.');
            return;
        }

        const taskData = await taskResponse.json();
        const task = taskData.data;

        // Populate form fields
        document.getElementById('titulo').value = task.titulo || '';
        document.getElementById('descripcion').value = task.descripcion || '';
        document.getElementById('fecha_entrega').value = task.fecha_entrega || '';
        document.getElementById('hora_entrega').value = task.hora_entrega || '23:59';
        document.getElementById('estado').value = task.estado || 'pendiente';

        // Trigger priority preview
        updatePriorityPreview();

    } catch (error) {
        showAlert('danger', 'Error al cargar la tarea.');
        return;
    }

    // Form submit
    const form = document.getElementById('editTaskForm');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

        const formData = {
            titulo: document.getElementById('titulo').value,
            descripcion: document.getElementById('descripcion').value,
            fecha_entrega: document.getElementById('fecha_entrega').value,
            hora_entrega: document.getElementById('hora_entrega').value,
            estado: document.getElementById('estado').value
        };

        fetch(`/api/tasks/${taskId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    showAlert('danger', data.error);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-check-lg me-2"></i>Guardar Cambios';
                } else {
                    showAlert('success', '¡Tarea actualizada exitosamente! Redirigiendo...');
                    setTimeout(() => {
                        window.location.href = '/tasks';
                    }, 1000);
                }
            })
            .catch(error => {
                showAlert('danger', 'Error de conexión. Verifica que el servidor esté ejecutándose.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-2"></i>Guardar Cambios';
            });
    });
});
