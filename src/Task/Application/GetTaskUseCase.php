<?php

namespace Core\Task\Application;

use Core\Task\Domain\TaskRepositoryInterface;

class GetTaskUseCase
{
    private $repo;

    public function __construct(TaskRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function execute($id)
    {
        return $this->repo->find($id);
    }
}
