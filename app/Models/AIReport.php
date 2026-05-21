<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Tenant;

class AIReport extends Model
{
    use HasFactory;

    protected $table = 'ai_reports';

    protected $fillable = [
        'tenant_id',
        'ai_role',
        'title',
        'message',
        'severity',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }
}
