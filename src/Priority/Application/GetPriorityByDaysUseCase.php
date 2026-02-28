<?php

namespace Core\Priority\Application;

use Core\Priority\Domain\PriorityRepositoryInterface;
use Core\Priority\Domain\Priority;

class GetPriorityByDaysUseCase
{
    private $repo;

    public function __construct(PriorityRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Obtiene la prioridad correspondiente según los días restantes.
     */
    public function execute(int $daysRemaining): ?Priority
    {
        return $this->repo->findByDays($daysRemaining);
    }
}
