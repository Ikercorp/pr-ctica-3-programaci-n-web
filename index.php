<?php

// Cargar autoloader de Composer (Google API Client y dependencias)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

/**
 * Autocargador simple compatible con PSR-4.
 * Cuando se intenta usar una clase en el namespace "App", buscará automáticamente
 * el archivo en el directorio "app".
 */
spl_autoload_register(function ($class) {
    // Prefijo de namespace específico del proyecto
    $prefix = 'App\\';

    // Directorio base para el prefijo de namespace
    $base_dir = __DIR__ . '/app/';

    // ¿La clase usa el prefijo de namespace?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // No, pasa al siguiente autocargador registrado
        return;
    }

    // Obtiene el nombre de clase relativo
    $relative_class = substr($class, $len);

    // Reemplaza el prefijo del namespace con el directorio base, reemplaza los
    // separadores de namespace con separadores de directorio y añade .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // Si el archivo existe, cárgalo
    if (file_exists($file)) {
        require $file;
    }
});

spl_autoload_register(function ($class) {
    $prefix = 'Core\\';
    $base_dir = __DIR__ . '/src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// Cargar helpers globales
require_once __DIR__ . '/app/helpers.php';

// Cargar variables de entorno
(new App\Framework\DotEnv(__DIR__ . '/.env'))->load();


use App\Framework\Route;

// 1. Obtener la URI y el método de la solicitud
$request_uri = $_SERVER['REQUEST_URI'];
$request_method = $_SERVER['REQUEST_METHOD'];

// 2. Eliminar la cadena de consulta de la URI
if (false !== $pos = strpos($request_uri, '?')) {
    $request_uri = substr($request_uri, 0, $pos);
}

// 3. Obtener y eliminar el base path (ej. si está en /pr-ctica-3-programaci-n-web-iker/)
$base_path = str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']);
if (!empty($base_path) && strpos($request_uri, $base_path) === 0) {
    $request_uri = substr($request_uri, strlen($base_path));
}
if ($request_uri === '') {
    $request_uri = '/';
}

// INTERRUPTOR DEL ENRUTADOR
// Verificar si la solicitud es para la API o para Google Callback
if (strpos($request_uri, '/api/') === 0 || strpos($request_uri, '/google/callback') === 0) {
    
    // Si es un callback de Google, añadir el query string original para obtener el code
    if (strpos($request_uri, '/google/callback') === 0) {
        // Redirigir internamente como si fuera /api/google/callback
        $request_uri = '/api/google/callback';
    }
    
    // --- ENRUTADOR DE API ---
    
    // Cargar rutas de la API
    require __DIR__ . '/routes/api.php';
    
    // Despachar la ruta
    App\Framework\Route::dispatch($request_uri, $request_method);

} else {

    // --- ENRUTADOR DE VISTAS (File-based Routing estilo Next.js) ---

    $route = trim($request_uri, '/');
    $view_path = __DIR__ . '/views/';
    $file_to_include = null;
    $params = [];

    // 1. Ruta Raíz
    if ($route === '' || $route === 'index.php') {
        $file_to_include = $view_path . 'main.php';
    } 
    // 2. Ruta exacta o Directorio/main.php
    else {
        $potential_file = $view_path . $route . '.php';
        $potential_dir_main = $view_path . $route . '/main.php';

        if (file_exists($potential_file)) {
            $file_to_include = $potential_file;
        } elseif (file_exists($potential_dir_main)) {
            $file_to_include = $potential_dir_main;
        } 
        // 3. Rutas Dinámicas (Lógica simple para 1 nivel de profundidad dinámico)
        else {
            // Dividimos la ruta en segmentos: user/123 -> ['user', '123']
            $segments = explode('/', $route);
            $current_path = $view_path;
            
            // Bandera para saber si logramos resolver toda la ruta
            $resolved = true;
            
            foreach ($segments as $index => $segment) {
                // Opción A: Coincidencia Exacta (Directorio o Archivo)
                // Verificamos si existe carpeta "segment"
                if (is_dir($current_path . $segment)) {
                    $current_path .= $segment . '/';
                    continue;
                }
                
                // Opción B: Archivo exacto "segment.php" (solo si es el último segmento)
                if ($index === count($segments) - 1 && file_exists($current_path . $segment . '.php')) {
                    $file_to_include = $current_path . $segment . '.php';
                    break;
                }

                // Opción C: Parámetro Dinámico [id].php
                // Solo buscamos esto si estamos en el último segmento (por ahora, para simplificar)
                // O si quisiéramos carpetas dinámicas [user]/posts, la lógica sería similar pero buscando is_dir
                
                $found_dynamic = false;
                
                if (is_dir($current_path)) {
                    $files = scandir($current_path);
                    foreach ($files as $file) {
                        if ($file === '.' || $file === '..') continue;

                        // Detectar patrón [algo].php
                        if (strpos($file, '[') === 0 && strpos($file, '].php') !== false) {
                            // Es un candidato dinámico
                            // Si estamos en el último segmento de la URL, este archivo es el destino
                            if ($index === count($segments) - 1) {
                                $param_name = substr($file, 1, strpos($file, ']') - 1);
                                $params[$param_name] = $segment;
                                $file_to_include = $current_path . $file;
                                $found_dynamic = true;
                                break;
                            }
                        }
                    }
                }

                if (!$found_dynamic) {
                    $resolved = false;
                    break;
                }
            }
        }
    }

    if ($file_to_include && file_exists($file_to_include)) {
        require $file_to_include;
    } else {
        http_response_code(404);
        echo "<h1>404 Not Found</h1>";
        echo "<p>The page '" . htmlspecialchars($route, ENT_QUOTES, 'UTF-8') . "' was not found.</p>";
    }
}


