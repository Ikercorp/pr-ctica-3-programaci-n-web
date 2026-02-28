<?php

namespace App\Models;

use App\Framework\Model;

class Task extends Model
{
    protected $table = 'tasks';
    protected $fillable = ['titulo', 'descripcion', 'fecha_entrega', 'hora_entrega', 'estado', 'priority_id', 'google_classroom_id', 'google_course_id', 'google_course_name'];

    /**
     * Obtener la prioridad asociada a esta tarea.
     */
    public function priority()
    {
        return $this->belongsTo(Priority::class, 'priority_id');
    }
}
