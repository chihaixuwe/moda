<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIContextSession extends Model
{
    protected $table = 'ai_context_sessions';
    protected $fillable = ['user_id', 'current_page', 'current_module', 'selected_rows', 'filters', 'current_entity'];
    protected $casts = [
        'selected_rows' => 'json',
        'filters' => 'json',
        'current_entity' => 'json',
    ];
}
