<?php

namespace Core\Task\Domain;

interface TaskRepositoryInterface
{
    public function create(array $data): Task;
    public function find($id): ?Task;
    public function update($id, array $data): bool;
    public function delete($id): bool;
    public function all(): array;
    public function findByGoogleClassroomId(string $id): ?Task;
    public function removeAllGoogleTasks(): int;
}
