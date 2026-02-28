<?php

namespace Core\Task\Infrastructure\Persistence;

use Core\Task\Domain\TaskRepositoryInterface;
use Core\Task\Domain\Task;
use App\Models\Task as EloquentModel;

class EloquentTaskRepository implements TaskRepositoryInterface
{
    public function create(array $data): Task
    {
        $model = EloquentModel::create($data);
        return $this->toDomain($model);
    }

    public function find($id): ?Task
    {
        $model = EloquentModel::find($id);
        return $model ? $this->toDomain($model) : null;
    }

    public function update($id, array $data): bool
    {
        $model = EloquentModel::find($id);
        if (!$model) return false;
        foreach ($data as $key => $value) {
            $model->$key = $value;
        }
        return $model->save() ? true : false;
    }

    public function delete($id): bool
    {
        $model = EloquentModel::find($id);
        return $model ? $model->delete() : false;
    }

    public function all(): array
    {
        $models = EloquentModel::all();
        return array_map(function ($model) {
            return $this->toDomain($model);
        }, $models);
    }

    public function findByGoogleClassroomId(string $id): ?Task
    {
        $models = EloquentModel::all();
        foreach ($models as $model) {
            if (isset($model->google_classroom_id) && $model->google_classroom_id === $id) {
                return $this->toDomain($model);
            }
        }
        return null;
    }

    public function removeAllGoogleTasks(): int
    {
        // Usar la conexión directa y ejecutar un query DELETE para evitar problemas con el ORM custom
        $db = EloquentModel::getDb();
        
        // Contar antes de eliminar
        $stmtCount = $db->query("SELECT COUNT(*) FROM tasks WHERE google_classroom_id IS NOT NULL AND google_classroom_id != ''");
        $count = (int) $stmtCount->fetchColumn();
        
        if ($count > 0) {
            $stmtDel = $db->prepare("DELETE FROM tasks WHERE google_classroom_id IS NOT NULL AND google_classroom_id != ''");
            $stmtDel->execute();
        }
        
        return $count;
    }

    private function toDomain($model): Task
    {
        $task = new Task(
            $model->id,
            $model->titulo ?? '',
            $model->descripcion ?? '',
            $model->fecha_entrega ?? '',
            $model->hora_entrega ?? '23:59',
            $model->estado ?? 'pendiente',
            $model->priority_id ?? null,
            $model->created_at ?? null
        );

        // Establecer campos de Google Classroom si existen
        if (!empty($model->google_classroom_id)) {
            $task->setGoogleClassroomId($model->google_classroom_id);
        }
        if (!empty($model->google_course_name)) {
            $task->setGoogleCourseName($model->google_course_name);
        }

        return $task;
    }
}
