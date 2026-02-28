/**
 * Create Task — Form logic for /tasks/create
 * 
 * Handles priority preview on date change and form submission via API.
 * Requires auth.js to be loaded first (handles authentication).
 */

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('createTaskForm');
    const fechaInput = document.getElementById('fecha_entrega');
    const previewCard = document.getElementById('priorityPreview');
    const previewPriority = document.getElementById('previewPriority');
    const previewDays = document.getElementById('previewDays');
    const previewIcon = document.getElementById('previewIcon');
    const alertContainer = document.getElementById('alertContainer');

    // Priority preview on date change
    fechaInput.addEventListener('change', function () {
        const fecha = new Date(this.value + 'T00:00:00');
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
    });

    // Form submission
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creando...';

        const formData = {
            titulo: document.getElementById('titulo').value,
            descripcion: document.getElementById('descripcion').value,
            fecha_entrega: document.getElementById('fecha_entrega').value,
            hora_entrega: document.getElementById('hora_entrega').value
        };

        fetch('/api/tasks', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    showAlert('danger', data.error);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-check-lg me-2"></i>Crear Tarea';
                } else {
                    showAlert('success', '¡Tarea creada exitosamente! Redirigiendo...');
                    setTimeout(() => {
                        window.location.href = '/tasks';
                    }, 1000);
                }
            })
            .catch(error => {
                showAlert('danger', 'Error de conexión. Verifica que el servidor esté ejecutándose.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-2"></i>Crear Tarea';
            });
    });

    function showAlert(type, message) {
        alertContainer.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}-fill me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }
});
