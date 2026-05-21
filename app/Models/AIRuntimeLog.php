<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIRuntimeLog extends Model
{
    protected $table = 'ai_runtime_logs';
    protected $fillable = ['prompt', 'execution_detail', 'hook_id', 'error', 'automation_id'];
}
