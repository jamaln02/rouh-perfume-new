<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'blend_id',
        'bottle_type',
        'bottle_size_ml',
        'oil_mix',
        'quantity',
        'unit_cost',
        'unit_price',
        'line_total',
        'line_cost',
        'packaging_items',
        'packaging_cost',
        'notes',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'line_cost' => 'decimal:2',
        'packaging_cost' => 'decimal:2',
        'oil_mix' => 'array',
        'packaging_items' => 'array',
    ];

public function order()
    {
        return $this->belongsTo(CustomerOrder::class, 'order_id');
    }

    public function blend()
    {
        return $this->belongsTo(CustomBlend::class);
    }

    public function calculateLineTotal(): void
    {
        $this->line_total = $this->unit_price * $this->quantity;
        $this->line_cost = $this->unit_cost * $this->quantity;
        $this->save();
    }

    public function calculateUnitCost(): float
    {
        // Calculate material cost based on oil mix
        if ($this->bottle_type === 'custom' && $this->oil_mix) {
            $oilCost = 0;
            foreach ($this->oil_mix as $mix) {
                $oil = EssentialOil::find($mix['oil_id']);
                if ($oil) {
                    $oilCost += ($oil->price_per_gram ?? 0) * $mix['grams'];
                }
            }
            // Add alcohol cost (350 SYP per liter = 0.35 SYP per ml)
            $bottleSizeMl = (int) str_replace('ml', '', $this->bottle_size_ml);
            $alcoholCost = $bottleSizeMl * 0.35;
            return $oilCost + $alcoholCost;
        } elseif ($this->blend_id) {
            return $this->blend->total_cost_per_bottle;
        }
        return 0;
    }

    public function calculatePackagingCost(): float
    {
        $packagingCost = 0;
        if ($this->packaging_items) {
            foreach ($this->packaging_items as $item) {
                $packaging = PackagingInventory::find($item['id']);
                if ($packaging) {
                    $packagingCost += ($packaging->price ?? 0) * $item['quantity'];
                }
            }
        }
        return $packagingCost;
    }
}