<?php
/*
================================================================================
  USER MODEL PATCH
================================================================================
  File ini BUKAN untuk replace. Ini PATCH untuk disisipkan ke model
  yang sudah ada di: app/Models/User.php

  Tambahkan trait/method di bawah ke class User yang sudah ada.
================================================================================
*/

// ============ LANGKAH 1: Tambah di $fillable ============
protected $fillable = [
    'first_name',
    'last_name',
    'email',
    'password',
    'role_id',              // ← TAMBAH INI
    'is_active',            // ← TAMBAH INI
    'must_change_password', // ← TAMBAH INI
];


// ============ LANGKAH 2: Tambah di $casts (kalau ada) ============
protected function casts(): array
{
    return [
        'email_verified_at'    => 'datetime',
        'password'             => 'hashed',
        'is_active'            => 'boolean',            // ← TAMBAH
        'must_change_password' => 'boolean',            // ← TAMBAH
    ];
}


// ============ LANGKAH 3: Tambah method berikut di dalam class ============

/**
 * Relasi ke role.
 */
public function role()
{
    return $this->belongsTo(\App\Models\Role::class);
}

/**
 * Cek apakah user punya role tertentu.
 *
 * @param string|array $roleName  nama role (bisa array untuk OR)
 */
public function hasRole($roleName): bool
{
    if (!$this->role) return false;

    if (is_array($roleName)) {
        return in_array($this->role->name, $roleName, true);
    }

    return $this->role->name === $roleName;
}

/**
 * Cek apakah user punya permission tertentu.
 */
public function hasPermission(string $permission): bool
{
    if (!$this->role) return false;
    return $this->role->hasPermission($permission);
}

/**
 * Shortcut untuk admin check.
 */
public function isAdmin(): bool
{
    return $this->hasRole('admin');
}

/**
 * Shortcut untuk kasir.
 */
public function isKasir(): bool
{
    return $this->hasRole('kasir');
}

/**
 * Cek apakah user ini staff dapur (role apapun).
 */
public function isKitchenStaff(): bool
{
    return $this->role && $this->role->isKitchenRole() && !$this->isAdmin();
}

/**
 * Kategori yang bisa di-handle user (untuk filter kitchen display).
 * Return collection of Category IDs.
 */
public function handledCategoryIds(): \Illuminate\Support\Collection
{
    if (!$this->role) return collect();
    return $this->role->categories()->pluck('categories.id');
}

/**
 * Tentukan halaman default setelah login berdasarkan role.
 */
public function defaultRoute(): string
{
    if ($this->isAdmin()) return route('home');
    if ($this->isKasir()) return route('cart.index');
    if ($this->isKitchenStaff()) return route('kitchen.index');
    return route('home');
}
