<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Mini Laravel</title>
    <link rel="stylesheet" href="/public/css/register.css">
</head>
<body>
    <div class="register-card">
        <h2>Crear Cuenta</h2>
        <form id="registerForm" action="/api/register" method="POST">
            <div class="form-group">
                <label for="name">Nombre Completo</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Juan Pérez" required>
            </div>

            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                <div id="passwordError" class="error-message"></div>
            </div>

            <button type="submit" class="btn-register">Registrarse</button>
        </form>
        <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
            ¿Ya tienes cuenta? <a href="/auth/login">Inicia sesión</a>
        </p>
    </div>

    <script src="/public/js/register.js"></script>
</body>
</html>

