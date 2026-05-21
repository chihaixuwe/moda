<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIHook extends Model
{
    protected $table = 'ai_hooks';
    protected $fillable = ['page', 'button_id', 'action', 'runtime_action_id', 'enabled'];
}
