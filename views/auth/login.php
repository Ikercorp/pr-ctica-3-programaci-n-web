<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Mini Laravel</title>
    <link rel="stylesheet" href="/public/css/login.css">
</head>
<body>
    <div class="login-card">
        <h2>Bienvenido</h2>
        <form id="loginForm" action="/api/login" method="POST">
            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="********" required>
            </div>

            <button type="submit" class="btn-login">Ingresar</button>
        </form>
        <p class="auth-footer">
            ¿No tienes cuenta? <a href="/auth/register">Regístrate aquí</a>
        </p>
    </div>

    <script src="/public/js/login.js"></script>
</body>
</html>

