<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mini Laravel</title>
    <link rel="stylesheet" href="/public/css/dashboard.css">
</head>
<body>
    <div id="loading" style="position:fixed;top:0;left:0;width:100%;height:100%;background:white;display:flex;justify-content:center;align-items:center;z-index:9999;">
        Cargando...
    </div>

    <div class="dashboard-container" style="display:none;" id="dashboardContent">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">Mini Laravel</div>
            <nav class="nav-links">
                <a href="/dashboard" class="active">Inicio</a>
                <a href="/tasks">📋 Tareas</a>
                <a href="/user/profile">Perfil</a>
                <a href="#">Configuración</a>
                <a href="#" id="logoutBtn" class="logout-link">Cerrar Sesión</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-bar">
                <h2>Dashboard</h2>
                <div class="user-info">
                    <span>Hola, <span id="userNameDisplay">Usuario</span></span>
                    <div class="avatar" id="userAvatar">U</div>
                </div>
            </header>

            <div class="cards-grid">
                <div class="card">
                    <h3>Usuarios</h3>
                    <p>1,234</p>
                </div>
                <div class="card">
                    <h3>Ventas</h3>
                    <p>$12,345</p>
                </div>
                <div class="card">
                    <h3>Visitas</h3>
                    <p>5,678</p>
                </div>
            </div>

            <section class="recent-activity">
                <h3>Actividad Reciente</h3>
                <ul>
                    <li>Nuevo usuario registrado: Ana García</li>
                    <li>Venta realizada: #12345</li>
                    <li>Actualización del sistema completada</li>
                </ul>
            </section>
        </main>
    </div>
    
    <script src="/public/js/dashboard.js"></script>
</body>
</html>
