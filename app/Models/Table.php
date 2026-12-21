<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Table extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'capacity', 'status', 'location', 'qr_token', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity' => 'integer',
    ];

    protected static function booted(): void
    {
        // Auto-generate qr_token saat create kalau belum ada
        static::creating(function (Table $table): void {
            if (empty($table->qr_token)) {
                $table->qr_token = Str::random(40);
            }
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function activeCartItems()
    {
        return $this->hasMany(OnlineCart::class);
    }

    /**
     * URL untuk QR code yang akan diprint dan ditempel di meja.
     */
    /** Nomor tampilan ("Meja {number}"): diambil dari nama, mis. "Meja 4" → "4", atau kode meja. */
    public function getNumberAttribute(): string
    {
        $n = trim(preg_replace('/^meja\s*/i', '', (string) $this->name));
        return $n !== '' ? $n : (string) $this->code;
    }

    public function getSelfOrderUrlAttribute(): string
    {
        return url("/order/{$this->qr_token}");
    }

    /**
     * Scope untuk meja yang aktif saja
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
