/**
 * Tasks List - JavaScript
 * Handles delete and complete actions via API
 */
document.addEventListener("DOMContentLoaded", function () {
  const alertContainer = document.getElementById("alertContainer");

  // Delete Buttons
  document.querySelectorAll(".btn-delete").forEach((btn) => {
    btn.addEventListener("click", function () {
      const taskId = this.getAttribute("data-id");
      const row = this.closest("tr");
      const taskName = row.querySelector("td:nth-child(2)").textContent;

      if (confirm(`¿Estás seguro de eliminar la tarea "${taskName}"?`)) {
        fetch(`/api/tasks/${taskId}`, {
          method: "DELETE",
          headers: { "Content-Type": "application/json" },
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              row.style.transition = "opacity 0.3s ease";
              row.style.opacity = "0";
              setTimeout(() => {
                row.remove();
                showAlert("success", "Tarea eliminada exitosamente.");
                // Reload to update stats
                setTimeout(() => location.reload(), 800);
              }, 300);
            } else {
              showAlert("danger", "Error al eliminar la tarea.");
            }
          })
          .catch(() => {
            showAlert("danger", "Error de conexión.");
          });
      }
    });
  });

  // Complete Buttons
  document.querySelectorAll(".btn-complete").forEach((btn) => {
    btn.addEventListener("click", function () {
      const taskId = this.getAttribute("data-id");

      fetch(`/api/tasks/${taskId}`, {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ estado: "completada" }),
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            showAlert("success", "Tarea marcada como completada.");
            setTimeout(() => location.reload(), 800);
          } else {
            showAlert("danger", "Error al actualizar la tarea.");
          }
        })
        .catch(() => {
          showAlert("danger", "Error de conexión.");
        });
    });
  });

  function showAlert(type, message) {
    alertContainer.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="bi bi-${type === "success" ? "check-circle" : "exclamation-triangle"}-fill me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
  }
});
