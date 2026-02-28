<?php

namespace App\Models;

use App\Framework\Model;

class Priority extends Model
{
    protected $table = 'priorities';
    protected $fillable = ['nombre', 'dias_minimos'];
}
