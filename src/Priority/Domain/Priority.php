<?php

namespace Core\Priority\Domain;

class Priority
{
    private $id;
    private $nombre;
    private $dias_minimos;
    private $created_at;

    public function __construct($id, $nombre, $dias_minimos, $created_at = null)
    {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->dias_minimos = $dias_minimos;
        $this->created_at = $created_at;
    }

    public function getId() { return $this->id; }
    public function getNombre() { return $this->nombre; }
    public function getDiasMinimos() { return $this->dias_minimos; }
    public function getCreatedAt() { return $this->created_at; }
}
