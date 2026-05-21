<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIDomainRegistry extends Model
{
    protected $table = 'ai_domain_registry';
    protected $fillable = ['name', 'domain', 'base_url'];
}
