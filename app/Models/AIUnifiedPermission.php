<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIUnifiedPermission extends Model
{
    protected $table = 'ai_permissions';
    protected $fillable = ['role_id', 'action', 'allowed'];
}
