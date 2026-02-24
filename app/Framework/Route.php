<?php

namespace App\Framework;

class Route
{
    protected static $routes = [];

    public static function get($uri, $action)
    {
        self::addRoute('GET', $uri, $action);
    }

    public static function post($uri, $action)
    {
        self::addRoute('POST', $uri, $action);
    }

    public static function put($uri, $action)
    {
        self::addRoute('PUT', $uri, $action);
    }

    public static function delete($uri, $action)
    {
        self::addRoute('DELETE', $uri, $action);
    }

    protected static function addRoute($method, $uri, $action)
    {
        self::$routes[] = [
            'method' => $method,
            'uri' => $uri,
            'action' => $action
        ];
    }

    public static function dispatch($uri, $method)
    {
        $requestPath = substr($uri, 4); // Elimina "/api"

        if ($requestPath === '' || $requestPath === '/') {
            $requestPath = '/';
        }

        foreach (self::$routes as $route) {
            // Convertir la ruta con parámetros {id} en una expresión regular
            // Ejemplo: /posts/{id} -> ^/posts/([^/]+)$
            $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $route['uri']);
            $pattern = "#^" . $pattern . "$#";

            if (preg_match($pattern, $requestPath, $matches) && $route['method'] === $method) {
                array_shift($matches); // Eliminar la coincidencia completa
                
                $action = $route['action'];
                $request = new Request();

                if (is_callable($action)) {
                    return call_user_func_array($action, array_merge([$request], $matches));
                }

                if (is_array($action) && count($action) === 2) {
                    $controllerName = $action[0];
                    $methodName = $action[1];

                    if (class_exists($controllerName) && method_exists($controllerName, $methodName)) {
                        $controller = new $controllerName();
                        
                        // Reflection to inject specific Request class (FormRequest)
                        $reflection = new \ReflectionMethod($controllerName, $methodName);
                        $parameters = $reflection->getParameters();
                        
                        $args = [];
                        
                        // Check first parameter type
                        if (isset($parameters[0])) {
                            $type = $parameters[0]->getType();
                            if ($type && !$type->isBuiltin()) {
                                $typeName = $type->getName();
                                // If it's a subclass of Request (like LoginRequest), instantiate it
                                if (is_subclass_of($typeName, 'App\Framework\Request') || $typeName === 'App\Framework\Request') {
                                    $args[] = new $typeName();
                                } else {
                                    $args[] = $request; // Default fallback
                                }
                            } else {
                                $args[] = $request;
                            }
                        }
                        
                        // Add route parameters
                        $args = array_merge($args, $matches);
                        
                        return call_user_func_array([$controller, $methodName], $args);
                    }
                }
            }
        }

        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Not Found']);
    }
}
