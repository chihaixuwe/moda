<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'warehouse',
        'quantity',
        'forecast_demand',
        'minimum_stock',
        'status',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}
