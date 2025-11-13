<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'description',
        'supplier_category_id', 'supplier_subcategory_id', 'supplier_id',
        'unit', 'unit_label',
        'avg_price', 'last_price',
        'current_stock', 'min_stock', 'max_stock',
        'image_path', 'is_active',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'avg_price'     => 'decimal:2',
        'last_price'    => 'decimal:2',
        'current_stock' => 'decimal:3',
        'min_stock'     => 'decimal:3',
        'max_stock'     => 'decimal:3',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(SupplierCategory::class, 'supplier_category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(SupplierSubcategory::class, 'supplier_subcategory_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    /**
     * Cek apakah stok saat ini di bawah min_stock.
     */
    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->min_stock;
    }

    /**
     * Update stok dengan catat ke stock_movements.
     */
    public function adjustStock(
        float $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?float $unitPrice = null,
        ?string $notes = null
    ): StockMovement {
        $stockBefore = $this->current_stock;
        $stockAfter = $stockBefore + $quantity;

        // Jangan biarkan stok minus
        if ($stockAfter < 0) {
            $stockAfter = 0;
        }

        $movement = $this->stockMovements()->create([
            'type'           => $type,
            'quantity'       => $quantity,
            'stock_before'   => $stockBefore,
            'stock_after'    => $stockAfter,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'unit_price'     => $unitPrice,
            'total_value'    => $unitPrice ? abs($quantity * $unitPrice) : null,
            'notes'          => $notes,
            'user_id'        => auth()->id(),
        ]);

        $this->update(['current_stock' => $stockAfter]);

        return $movement;
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeLowStock($q)
    {
        return $q->whereColumn('current_stock', '<=', 'min_stock');
    }

    public function scopeForKitchen($q, int $kitchenCategoryId)
    {
        return $q->whereHas('subcategory', function ($sub) use ($kitchenCategoryId) {
            $sub->where('kitchen_category_id', $kitchenCategoryId);
        });
    }
}
