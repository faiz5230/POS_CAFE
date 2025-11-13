<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyClosing extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_APPROVED_WITH_NOTES = 'approved_with_notes';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'closing_date',
        'cashier_id',
        'total_orders_count',
        'total_amount',
        'payment_breakdown',
        'category_breakdown',
        'cash_counted',
        'cash_expected',
        'cash_difference',
        'cashier_notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_notes',
        'order_ids',
    ];

    protected $casts = [
        'closing_date'        => 'date',
        'reviewed_at'         => 'datetime',
        'payment_breakdown'   => 'array',
        'category_breakdown'  => 'array',
        'order_ids'           => 'array',
        'total_amount'        => 'decimal:2',
        'cash_counted'        => 'decimal:2',
        'cash_expected'       => 'decimal:2',
        'cash_difference'     => 'decimal:2',
    ];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'closing_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_APPROVED_WITH_NOTES], true);
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            self::STATUS_PENDING             => '⏳ Menunggu Approval',
            self::STATUS_APPROVED            => '✅ Disetujui',
            self::STATUS_APPROVED_WITH_NOTES => '✅ Disetujui dengan Catatan',
            self::STATUS_REJECTED            => '❌ Ditolak',
            default                          => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            self::STATUS_PENDING             => '#ff9800',
            self::STATUS_APPROVED            => '#4caf50',
            self::STATUS_APPROVED_WITH_NOTES => '#2196f3',
            self::STATUS_REJECTED            => '#f44336',
            default                          => '#999',
        };
    }
}
