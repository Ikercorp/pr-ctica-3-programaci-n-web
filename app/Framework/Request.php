<?php

namespace App\Framework;

use App\Framework\Validator;

class Request
{
    protected $params;
    protected $method;
    protected $uri;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->uri = $_SERVER['REQUEST_URI'];
        
        // 1. Obtener parámetros de consulta (GET)
        $query = $_GET;

        // 2. Obtener datos del cuerpo (POST o JSON)
        $body = [];
        
        // Si el contenido es JSON
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            $body = json_decode($input, true) ?? [];
        } else {
            // Si es un formulario estándar
            $body = $_POST;
        }

        // Fusionar todo en un solo array de parámetros
        $this->params = array_merge($query, $body);
    }

    /**
     * Obtener todos los parámetros.
     */
    public function all()
    {
        return $this->params;
    }

    /**
     * Obtener un parámetro específico.
     */
    public function input($key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }
}
