<?php

namespace App\Models;

use App\Framework\Model;

class User extends Model
{
    // Attributes that can be mass-assigned
    protected $fillable = ['name', 'email', 'password'];
}
