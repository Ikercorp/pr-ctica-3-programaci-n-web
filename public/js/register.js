document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const name = document.getElementById('name').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const errorMsg = document.getElementById('passwordError');

    // Limpiar mensaje de error previo
    errorMsg.style.display = 'none';
    errorMsg.innerText = '';

    // Validar que las contraseñas coincidan
    if (password !== confirmPassword) {
        errorMsg.style.display = 'block';
        errorMsg.innerText = 'Las contraseñas no coinciden';
        return;
    }

    try {
        const response = await fetch('/api/register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ name, email, password })
        });

        const data = await response.json();

        if (response.ok) {
            alert('Registro exitoso. Ahora puedes iniciar sesión.');
            window.location.href = '/auth/login';
        } else {
            // Mostrar error de la API
            let message = data.error || 'Error al registrarse';
            
            if (data.details) {
                message += ':\n';
                for (const [field, msgs] of Object.entries(data.details)) {
                    message += `- ${msgs.join(', ')}\n`;
                }
            }
            
            errorMsg.style.display = 'block';
            errorMsg.innerText = message;
        }
    } catch (error) {
        console.error('Error:', error);
        errorMsg.style.display = 'block';
        errorMsg.innerText = 'Ocurrió un error de conexión.';
    }
});

