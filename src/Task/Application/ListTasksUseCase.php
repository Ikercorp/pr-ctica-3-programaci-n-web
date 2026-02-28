<?php

namespace Core\Task\Application;

use Core\Task\Domain\TaskRepositoryInterface;

class ListTasksUseCase
{
    private $repo;

    public function __construct(TaskRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Lista todas las tareas y recalcula la prioridad de cada una.
     * Esto asegura que la prioridad siempre refleje los días restantes actuales.
     */
    public function execute(): array
    {
        $tasks = $this->repo->all();
        $calcPriority = new CalculatePriorityUseCase();

        foreach ($tasks as $task) {
            $priorityData = $calcPriority->execute($task->getFechaEntrega());
            
            // Actualizar priority_id en la base de datos si cambió
            if ($task->getPriorityId() != $priorityData['priority_id']) {
                $this->repo->update($task->getId(), [
                    'priority_id' => $priorityData['priority_id']
                ]);
            }

            // Establecer datos calculados en la entidad
            $task->setDiasRestantes($priorityData['dias_restantes']);
            $task->setPriorityNombre($priorityData['priority_nombre']);
            $task->setPriorityId($priorityData['priority_id']);
        }

        return $tasks;
    }
}
