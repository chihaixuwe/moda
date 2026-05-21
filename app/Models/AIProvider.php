<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIProvider extends Model
{
    protected $table = 'ai_providers';
    protected $fillable = ['provider_type', 'host', 'api_key', 'model', 'enabled', 'paused', 'status'];
    protected $hidden = ['api_key'];

    public function health()
    {
        return $this->hasOne(AIProviderHealth::class, 'provider_id');
    }
}
