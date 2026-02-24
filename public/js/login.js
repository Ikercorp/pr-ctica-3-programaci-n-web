document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const errorMsg = document.createElement('p'); // Elemento para mostrar errores dinámicos
    errorMsg.style.color = 'red';
    errorMsg.style.textAlign = 'center';
    
    // Limpiar mensajes de error previos
    const existingError = this.querySelector('p[style*="red"]');
    if (existingError) existingError.remove();

    if (!email || !password) {
        alert('Por favor completa todos los campos.');
        return;
    }

    try {
        const response = await fetch('/api/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email, password })
        });

        const data = await response.json();

        if (response.ok) {
            // Guardar token JWT
            if (data.token) {
                localStorage.setItem('auth_token', data.token);
            }
            window.location.href = '/dashboard';
        } else {
            // Mostrar error de la API
            errorMsg.innerText = data.error || 'Error al iniciar sesión';
            this.appendChild(errorMsg);
        }
    } catch (error) {
        console.error('Error:', error);
        errorMsg.innerText = 'Ocurrió un error de conexión.';
        this.appendChild(errorMsg);
    }
});

