<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackagingInventory extends Model
{
    use HasFactory;

    protected $table = 'packaging_inventory';

    protected $fillable = [
        'type',
        'name',
        'name_ar',
        'size_ml',
        'dimensions',
        'price',
        'current_stock',
        'min_stock',
        'supplier',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'current_stock' => 'integer',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->min_stock;
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}