<?php

namespace Core\Auth\Infrastructure\Http\Controllers;

use App\Framework\Request;
use App\Framework\JWT;
use App\Requests\RegisterRequest;
use App\Requests\LoginRequest;
use Core\Auth\Infrastructure\EloquentUserRepository;
use Core\Auth\Application\RegisterUserUseCase;
use Core\Auth\Application\LoginUserUseCase;
use Core\Auth\Application\FindUserUseCase;

class AuthController
{
    private $userRepository;

    public function __construct()
    {
        // Manual DI: In a real app, a container would handle this
        $this->userRepository = new EloquentUserRepository();
    }

    /**
     * Registra un nuevo usuario.
     * 
     * @param RegisterRequest $request
     */
    public function register(RegisterRequest $request)
    {
        $data = $request->all();

        // Validación ya manejada por RegisterRequest.

        // 2. Ejecutar Caso de Uso
        try {
            $useCase = new RegisterUserUseCase($this->userRepository);
            $user = $useCase->execute(
                $data['name'],
                $data['email'],
                $data['password']
            );

            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'Usuario registrado exitosamente',
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail()
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Error al registrar usuario: ' . $e->getMessage()]);
        }
    }

    /**
     * Inicia sesión y devuelve un JWT.
     * 
     * @param LoginRequest $request
     */
    public function login(LoginRequest $request)
    {
        $data = $request->all();

        // Validación ya manejada por LoginRequest.

        // 2. Ejecutar Caso de Uso
        $useCase = new LoginUserUseCase($this->userRepository);
        $result = $useCase->execute($data['email'], $data['password']);

        if (!$result) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Credenciales inválidas.']);
            return;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'message' => 'Sesión iniciada correctamente',
            'token' => $result['token'],
            'user' => [
                'id' => $result['user']->getId(),
                'name' => $result['user']->getName(),
                'email' => $result['user']->getEmail()
            ]
        ]);
    }

    /**
     * Obtiene el usuario autenticado basado en el token JWT.
     * 
     * @param Request $request
     */
    public function me(Request $request)
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Token no proporcionado o inválido']);
            return;
        }

        $token = $matches[1];
        $payload = JWT::decode($token);

        if (!$payload) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Token inválido o expirado']);
            return;
        }

        $useCase = new FindUserUseCase($this->userRepository);
        $user = $useCase->execute($payload['sub']);

        if (!$user) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Usuario no encontrado']);
            return;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail()
            ]
        ]);
    }

    public function logout()
    {
        // Stateless: Client simply discards token.
        header('Content-Type: application/json');
        echo json_encode(['message' => 'Logged out successfully']);
    }
}
