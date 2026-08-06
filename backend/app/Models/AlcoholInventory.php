<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlcoholInventory extends Model
{
    use HasFactory;

    protected $table = 'alcohol_inventory';

    protected $fillable = [
        'price_per_liter',
        'current_stock_ml',
        'min_stock_ml',
        'supplier',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'price_per_liter' => 'decimal:2',
        'current_stock_ml' => 'decimal:2',
        'min_stock_ml' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function isLowStock(): bool
    {
        return $this->current_stock_ml <= $this->min_stock_ml;
    }

    public function getPricePerMl(): float
    {
        return $this->price_per_liter / 1000; // Convert liter price to ml price
    }
}