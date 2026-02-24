<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Perfil de Usuario</title>
</head>
<body>
    <h1>Perfil de Usuario Dinámico</h1>
    <p>Estás viendo el perfil del ID: <strong><?php echo htmlspecialchars($params['id'] ?? 'Desconocido'); ?></strong></p>
    <p>Este archivo se encuentra en: <code>views/user/[id].php</code></p>
</body>
</html>
