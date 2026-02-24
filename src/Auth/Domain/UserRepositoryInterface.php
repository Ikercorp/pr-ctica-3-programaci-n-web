<?php

namespace Core\Auth\Domain;

interface UserRepositoryInterface
{
    public function create(string $name, string $email, string $password): User;
    public function findByEmail(string $email): ?User;
    public function findById($id): ?User;
}
