<?php

namespace Core\Auth\Application;

use Core\Auth\Domain\UserRepositoryInterface;
use Core\Auth\Domain\User;

class FindUserUseCase
{
    private $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function execute($id): ?User
    {
        return $this->userRepository->findById($id);
    }
}
