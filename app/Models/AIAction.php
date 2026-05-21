<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIAction extends Model
{
    use HasFactory;

    protected $table = 'ai_actions';

    protected $fillable = [
        'tenant_id',
        'action_type',
        'reference_type',
        'reference_id',
        'details',
        'status',
    ];

    protected $casts = [
        'details' => 'array',
    ];
}
