<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'type', 'config', 'status'];

    protected $casts = [
        'config' => 'array',
    ];
}
