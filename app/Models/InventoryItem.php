<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'sku',
        'unit',
        'current_quantity',
        'minimum_quantity',
        'unit_cost',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'current_quantity' => 'decimal:3',
            'minimum_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function workOrderMaterials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function purchaseReceivingItems(): HasMany
    {
        return $this->hasMany(PurchaseReceivingItem::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

}
