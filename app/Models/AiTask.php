<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiTask extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'type', 'payload', 'status', 'result'];

    protected $casts = [
        'payload' => 'array',
        'result' => 'array',
    ];
}
