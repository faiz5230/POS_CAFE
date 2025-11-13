<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $fillable = [
        'product_id',
        'supplier_item_id',
        'quantity',
        'unit_input',
        'quantity_base',
        'notes',
    ];

    protected $casts = [
        'quantity'      => 'decimal:4',
        'quantity_base' => 'decimal:6',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplierItem(): BelongsTo
    {
        return $this->belongsTo(SupplierItem::class);
    }
}
