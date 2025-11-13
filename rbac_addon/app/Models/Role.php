<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'description',
        'permissions',
        'icon',
        'color',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active'   => 'boolean',
    ];

    /**
     * Kategori yang bisa di-handle role ini (untuk role dapur).
     * Contoh: role 'dapur_kopi' → categories = [Kopi, Minuman]
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'role_categories');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Cek apakah role punya permission tertentu.
     */
    public function hasPermission(string $permission): bool
    {
        $perms = $this->permissions ?? [];
        return in_array($permission, $perms, true) || in_array('*', $perms, true);
    }

    /**
     * Cek apakah role ini role dapur (punya kitchen.view permission).
     */
    public function isKitchenRole(): bool
    {
        return $this->hasPermission('kitchen.view');
    }

    /**
     * Cek apakah role ini admin.
     */
    public function isAdmin(): bool
    {
        return $this->name === 'admin';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
