<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_USAGE = 'usage';
    public const TYPE_ADJUSTMENT = 'adjustment';
    public const TYPE_WASTE = 'waste';

    protected $fillable = [
        'supplier_item_id', 'type', 'quantity',
        'stock_before', 'stock_after',
        'reference_type', 'reference_id',
        'unit_price', 'total_value',
        'notes', 'user_id',
    ];

    protected $casts = [
        'quantity'     => 'decimal:3',
        'stock_before' => 'decimal:3',
        'stock_after'  => 'decimal:3',
        'unit_price'   => 'decimal:2',
        'total_value'  => 'decimal:2',
    ];

    public function supplierItem(): BelongsTo
    {
        return $this->belongsTo(SupplierItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match($this->type) {
            self::TYPE_PURCHASE   => '📥 Pembelian',
            self::TYPE_USAGE      => '🍽️ Pemakaian',
            self::TYPE_ADJUSTMENT => '🔧 Koreksi',
            self::TYPE_WASTE      => '🗑️ Rusak/Buang',
            default               => $this->type,
        };
    }
}
