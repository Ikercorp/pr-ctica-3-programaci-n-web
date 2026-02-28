<?php

namespace Core\Task\Application;

use Core\Priority\Infrastructure\Persistence\EloquentPriorityRepository;
use Core\Priority\Application\GetPriorityByDaysUseCase;

/**
 * Caso de Uso: Calcular Prioridad Automáticamente
 * 
 * La prioridad se calcula en función de los días restantes hasta la fecha de entrega:
 *   > 7 días  → Baja
 *   4-7 días  → Media
 *   1-3 días  → Alta
 *   ≤ 0 días  → Crítica
 */
class CalculatePriorityUseCase
{
    /**
     * Calcula los días restantes y devuelve el priority_id correspondiente.
     *
     * @param string $fechaEntrega Fecha de entrega en formato Y-m-d.
     * @return array ['priority_id' => int, 'dias_restantes' => int, 'priority_nombre' => string]
     */
    public function execute(string $fechaEntrega): array
    {
        $hoy = new \DateTime();
        $hoy->setTime(0, 0, 0);
        $entrega = new \DateTime($fechaEntrega);
        $entrega->setTime(0, 0, 0);

        $diff = $hoy->diff($entrega);
        $diasRestantes = $diff->invert ? -$diff->days : $diff->days;

        // Buscar la prioridad en la base de datos
        $priorityRepo = new EloquentPriorityRepository();
        $useCase = new GetPriorityByDaysUseCase($priorityRepo);
        $priority = $useCase->execute($diasRestantes);

        return [
            'priority_id' => $priority ? $priority->getId() : null,
            'dias_restantes' => $diasRestantes,
            'priority_nombre' => $priority ? $priority->getNombre() : 'Sin Prioridad',
        ];
    }
}
