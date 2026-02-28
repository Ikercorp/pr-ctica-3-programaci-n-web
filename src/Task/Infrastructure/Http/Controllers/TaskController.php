<?php

namespace Core\Task\Infrastructure\Http\Controllers;

use App\Framework\Request;
use Core\Task\Infrastructure\Persistence\EloquentTaskRepository;
use Core\Task\Application\CreateTaskUseCase;
use Core\Task\Application\GetTaskUseCase;
use Core\Task\Application\ListTasksUseCase;
use Core\Task\Application\UpdateTaskUseCase;
use Core\Task\Application\DeleteTaskUseCase;

class TaskController
{
    private $repo;

    public function __construct()
    {
        $this->repo = new EloquentTaskRepository();
    }

    /**
     * GET /api/tasks — Lista todas las tareas (JSON).
     */
    public function index()
    {
        $useCase = new ListTasksUseCase($this->repo);
        $tasks = $useCase->execute();

        $data = array_map(function ($task) {
            return $task->toArray();
        }, $tasks);

        header('Content-Type: application/json');
        echo json_encode(['data' => $data]);
    }

    /**
     * GET /api/tasks/{id} — Obtener una tarea (JSON).
     */
    public function show(Request $request, $id)
    {
        $useCase = new GetTaskUseCase($this->repo);
        $task = $useCase->execute($id);

        header('Content-Type: application/json');
        if ($task) {
            echo json_encode(['data' => $task->toArray()]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Tarea no encontrada']);
        }
    }

    /**
     * POST /api/tasks — Crear una nueva tarea (JSON).
     */
    public function store(Request $request)
    {
        $data = $request->all();

        // Validación básica
        if (empty($data['titulo']) || empty($data['fecha_entrega'])) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'El título y la fecha de entrega son obligatorios.']);
            return;
        }

        $useCase = new CreateTaskUseCase($this->repo);
        $task = $useCase->execute($data);

        header('Content-Type: application/json');
        http_response_code(201);
        echo json_encode([
            'data' => $task->toArray(),
            'message' => 'Tarea creada exitosamente'
        ]);
    }

    /**
     * PUT /api/tasks/{id} — Actualizar una tarea (JSON).
     */
    public function update(Request $request, $id)
    {
        $useCase = new UpdateTaskUseCase($this->repo);
        $success = $useCase->execute($id, $request->all());

        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $success ? 'Tarea actualizada exitosamente' : 'Error al actualizar'
        ]);
    }

    /**
     * DELETE /api/tasks/{id} — Eliminar una tarea (JSON).
     */
    public function destroy(Request $request, $id)
    {
        $useCase = new DeleteTaskUseCase($this->repo);
        $success = $useCase->execute($id);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $success ? 'Tarea eliminada exitosamente' : 'Error al eliminar'
        ]);
    }
}
