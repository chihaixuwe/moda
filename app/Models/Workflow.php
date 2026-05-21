<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'definition', 'status'];

    protected $casts = [
        'definition' => 'array',
    ];
}
