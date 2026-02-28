<?php

namespace Core\Priority\Domain;

interface PriorityRepositoryInterface
{
    public function find($id): ?Priority;
    public function findByDays(int $daysRemaining): ?Priority;
    public function all(): array;
}
