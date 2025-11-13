<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'purchase_number', 'purchase_date', 'supplier_id',
        'input_mode', 'invoice_image_path', 'invoice_number',
        'subtotal', 'discount', 'tax', 'total',
        'status', 'notes',
        'created_by', 'approved_by', 'approved_at', 'rejection_reason',
        'payment_method', 'due_date', 'is_paid',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'due_date'      => 'date',
        'approved_at'   => 'datetime',
        'is_paid'       => 'boolean',
        'subtotal'      => 'decimal:2',
        'discount'      => 'decimal:2',
        'tax'           => 'decimal:2',
        'total'         => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT    => '📝 Draft',
            self::STATUS_PENDING  => '⏳ Menunggu Approval',
            self::STATUS_APPROVED => '✅ Disetujui',
            self::STATUS_REJECTED => '❌ Ditolak',
            default               => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT    => '#6c757d',
            self::STATUS_PENDING  => '#ff9800',
            self::STATUS_APPROVED => '#28a745',
            self::STATUS_REJECTED => '#dc3545',
            default               => '#999',
        };
    }

    /**
     * Generate purchase number berikutnya: PO-202604-0001
     */
    public static function generatePurchaseNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ym') . '-';
        $last = self::where('purchase_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('purchase_number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
