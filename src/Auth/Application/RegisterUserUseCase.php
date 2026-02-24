<?php

namespace Core\Auth\Application;

use Core\Auth\Domain\UserRepositoryInterface;
use Core\Auth\Domain\User;

class RegisterUserUseCase
{
    private $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function execute(string $name, string $email, string $password): User
    {
        // Business rule: Password hashing belongs to application/domain logic, not infrastructure
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        return $this->userRepository->create($name, $email, $hashedPassword);
    }
}
