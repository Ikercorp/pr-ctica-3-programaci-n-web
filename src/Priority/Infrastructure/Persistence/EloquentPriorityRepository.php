<?php

namespace Core\Priority\Infrastructure\Persistence;

use Core\Priority\Domain\PriorityRepositoryInterface;
use Core\Priority\Domain\Priority;
use App\Models\Priority as EloquentModel;

class EloquentPriorityRepository implements PriorityRepositoryInterface
{
    public function find($id): ?Priority
    {
        $model = EloquentModel::find($id);
        return $model ? $this->toDomain($model) : null;
    }

    /**
     * Encuentra la prioridad correspondiente según los días restantes.
     * Lógica:
     *   > 7 días  → Baja (dias_minimos = 8)
     *   4-7 días  → Media (dias_minimos = 4)
     *   1-3 días  → Alta (dias_minimos = 1)
     *   ≤ 0 días  → Crítica (dias_minimos = 0)
     */
    public function findByDays(int $daysRemaining): ?Priority
    {
        if ($daysRemaining <= 0) {
            $results = EloquentModel::where('nombre', 'Crítica');
        } elseif ($daysRemaining <= 3) {
            $results = EloquentModel::where('nombre', 'Alta');
        } elseif ($daysRemaining <= 7) {
            $results = EloquentModel::where('nombre', 'Media');
        } else {
            $results = EloquentModel::where('nombre', 'Baja');
        }

        if (!empty($results) && isset($results[0])) {
            return $this->toDomain($results[0]);
        }

        return null;
    }

    public function all(): array
    {
        $models = EloquentModel::all();
        return array_map(function ($model) {
            return $this->toDomain($model);
        }, $models);
    }

    private function toDomain($model): Priority
    {
        return new Priority(
            $model->id,
            $model->nombre,
            $model->dias_minimos,
            $model->created_at ?? null
        );
    }
}
