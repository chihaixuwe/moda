<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIProviderHealth extends Model
{
    protected $table = 'ai_provider_health';
    protected $fillable = ['provider_id', 'response_time', 'tokens_used', 'is_online', 'failure_count'];

    public function provider()
    {
        return $this->belongsTo(AIProvider::class, 'provider_id');
    }
}
