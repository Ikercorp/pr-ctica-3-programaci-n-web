<?php

namespace Core\Task\Application;

use Core\Task\Domain\TaskRepositoryInterface;

class UpdateTaskUseCase
{
    private $repo;

    public function __construct(TaskRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function execute($id, array $data)
    {
        // Si se actualiza la fecha de entrega, recalcular prioridad
        if (isset($data['fecha_entrega'])) {
            $calcPriority = new CalculatePriorityUseCase();
            $priorityData = $calcPriority->execute($data['fecha_entrega']);
            $data['priority_id'] = $priorityData['priority_id'];
        }

        return $this->repo->update($id, $data);
    }
}
