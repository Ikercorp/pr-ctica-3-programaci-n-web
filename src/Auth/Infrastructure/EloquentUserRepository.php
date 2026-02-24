<?php

namespace Core\Auth\Infrastructure;

use Core\Auth\Domain\UserRepositoryInterface;
use Core\Auth\Domain\User;
use App\Models\User as EloquentUser;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function create(string $name, string $email, string $password): User
    {
        $eloquentUser = EloquentUser::create([
            'name' => $name,
            'email' => $email,
            'password' => $password
        ]);

        return $this->toDomain($eloquentUser);
    }

    public function findByEmail(string $email): ?User
    {
        $users = EloquentUser::where('email', $email);
        $eloquentUser = $users[0] ?? null;

        if (!$eloquentUser) {
            return null;
        }

        return $this->toDomain($eloquentUser);
    }
    
    public function findById($id): ?User
    {
        $eloquentUser = EloquentUser::find($id);
        
        if (!$eloquentUser) {
            return null;
        }
        
        return $this->toDomain($eloquentUser);
    }

    private function toDomain(EloquentUser $eloquentUser): User
    {
        return new User(
            $eloquentUser->id,
            $eloquentUser->name,
            $eloquentUser->email,
            $eloquentUser->password
        );
    }
}
