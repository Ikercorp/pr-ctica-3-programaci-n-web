<?php

namespace Core\Task\Domain;

class Task
{
    private $id;
    private $titulo;
    private $descripcion;
    private $fecha_entrega;
    private $hora_entrega;
    private $estado;
    private $priority_id;
    private $created_at;

    // Campos calculados (no persistidos directamente como parte de la entidad base)
    private $dias_restantes;
    private $priority_nombre;

    // Campos de Google Classroom
    private $google_classroom_id;
    private $google_course_name;

    public function __construct($id, $titulo, $descripcion, $fecha_entrega, $hora_entrega, $estado, $priority_id = null, $created_at = null)
    {
        $this->id = $id;
        $this->titulo = $titulo;
        $this->descripcion = $descripcion;
        $this->fecha_entrega = $fecha_entrega;
        $this->hora_entrega = $hora_entrega;
        $this->estado = $estado;
        $this->priority_id = $priority_id;
        $this->created_at = $created_at;
    }

    public function getId() { return $this->id; }
    public function getTitulo() { return $this->titulo; }
    public function getDescripcion() { return $this->descripcion; }
    public function getFechaEntrega() { return $this->fecha_entrega; }
    public function getHoraEntrega() { return $this->hora_entrega; }
    public function getEstado() { return $this->estado; }
    public function getPriorityId() { return $this->priority_id; }
    public function getCreatedAt() { return $this->created_at; }

    public function setPriorityId($priorityId) { $this->priority_id = $priorityId; }
    public function setDiasRestantes($dias) { $this->dias_restantes = $dias; }
    public function getDiasRestantes() { return $this->dias_restantes; }
    public function setPriorityNombre($nombre) { $this->priority_nombre = $nombre; }
    public function getPriorityNombre() { return $this->priority_nombre; }

    public function setGoogleClassroomId($id) { $this->google_classroom_id = $id; }
    public function getGoogleClassroomId() { return $this->google_classroom_id; }
    public function setGoogleCourseName($name) { $this->google_course_name = $name; }
    public function getGoogleCourseName() { return $this->google_course_name; }

    /**
     * Convierte la entidad a un array asociativo.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'fecha_entrega' => $this->fecha_entrega,
            'hora_entrega' => $this->hora_entrega,
            'estado' => $this->estado,
            'priority_id' => $this->priority_id,
            'dias_restantes' => $this->dias_restantes,
            'priority_nombre' => $this->priority_nombre,
            'created_at' => $this->created_at,
            'google_classroom_id' => $this->google_classroom_id,
            'google_course_name' => $this->google_course_name,
        ];
    }
}
