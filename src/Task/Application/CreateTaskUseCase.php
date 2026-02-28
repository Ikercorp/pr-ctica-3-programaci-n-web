<?php

namespace Core\Task\Application;

use Core\Task\Domain\TaskRepositoryInterface;

class CreateTaskUseCase
{
    private $repo;

    public function __construct(TaskRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Crea una tarea y calcula su prioridad automáticamente.
     */
    public function execute(array $data)
    {
        // Calcular prioridad automáticamente
        $calcPriority = new CalculatePriorityUseCase();
        $priorityData = $calcPriority->execute($data['fecha_entrega']);
        $data['priority_id'] = $priorityData['priority_id'];

        return $this->repo->create($data);
    }
}
