<?php

namespace Core\Auth\Application;

use Core\Auth\Domain\UserRepositoryInterface;
use Core\Auth\Domain\User;
use App\Framework\JWT;

class LoginUserUseCase
{
    private $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function execute(string $email, string $password): ?array
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !password_verify($password, $user->getPassword())) {
            return null;
        }

        // Generate JWT
        $payload = [
            'sub' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail()
        ];
        
        $token = JWT::encode($payload);

        return [
            'token' => $token,
            'user' => $user
        ];
    }
}
