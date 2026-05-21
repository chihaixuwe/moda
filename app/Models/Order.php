<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'status',
        'total',
        'currency',
        'items',
        'meta',
    ];

    protected $casts = [
        'items' => 'array',
        'meta' => 'array',
    ];
}
