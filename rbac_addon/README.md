# 🔐 RBAC Addon — Role-based Access Control

> Addon untuk menambahkan sistem **user management** dengan role-based access ke Laravel-POS.
>
> Prasyarat: `categories_addon` sudah terinstall (dibutuhkan untuk filter dapur per kategori).

---

## 🎯 Role yang Tersedia

| Role | Icon | Permission | Catatan |
|---|---|---|---|
| **Administrator** | 👑 | Semua | Full access |
| **Kasir** | 💰 | POS, Orders, Payment, Print, Customers, Reports | Handle pembayaran |
| **Dapur Kopi / Barista** | ☕ | Kitchen Display — hanya **Kopi + Minuman** | |
| **Dapur Makanan** | 🍽️ | Kitchen Display — hanya **Makanan** | |
| **Dapur Dessert** | 🍰 | Kitchen Display — hanya **Dessert** | |
| **Dapur Cemilan** | 🍟 | Kitchen Display — hanya **Cemilan** | |

**Filter Dapur Per Kategori:**
Jika user punya role "Dapur Kopi", maka di Kitchen Display mereka hanya akan melihat order yang **ADA itemnya dari kategori Kopi ATAU Minuman**. Order yang cuma berisi Makanan tidak akan muncul.

---

## 📦 Isi Paket

```
rbac_addon/
├── README.md                          ← File ini
├── install.sh                         ← Installer
├── database/
│   ├── migrations/
│   │   └── 2026_04_24_100000_create_roles_and_permissions.php
│   └── seeders/
│       └── RolesSeeder.php            ← auto-seed 6 role default
├── app/
│   ├── Models/
│   │   ├── Role.php                   ← model baru
│   │   └── _USER_MODEL_PATCH.php      ← REFERENSI patch User model
│   ├── Http/
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php
│   │   │   └── CheckPermission.php
│   │   └── Controllers/
│   │       ├── Admin/UserController.php
│   │       ├── Kitchen/KitchenController.php  ← UPDATED (filter by role)
│   │       └── Auth/_LOGIN_REDIRECT_PATCH.php ← REFERENSI
└── resources/views/
    ├── admin/users/
    │   ├── index.blade.php
    │   └── form.blade.php
    └── layouts/
        └── _SIDEBAR_PATCH.blade.php   ← REFERENSI sidebar
```

---

## 🚀 Cara Install

### Langkah 1 — Jalankan Installer

```bash
cd ~/projects/laravel-pos
unzip rbac_addon.zip
bash rbac_addon/install.sh
```

Installer akan:
- Copy migrations, seeder, model, middleware, controller, view
- Run migration (bikin tabel `roles` + `role_categories` + tambah kolom `role_id`, `is_active`, `must_change_password` di `users`)
- Run RolesSeeder (bikin 6 role default + assign user admin yang ada ke role Admin)

### Langkah 2 — Update `app/Models/User.php`

Buka `rbac_addon/app/Models/_USER_MODEL_PATCH.php` untuk lihat lengkap. Ringkasnya:

**(a)** Tambah ke `$fillable`:
```php
'role_id', 'is_active', 'must_change_password',
```

**(b)** Tambah casts:
```php
'is_active' => 'boolean',
'must_change_password' => 'boolean',
```

**(c)** Tambah methods:
```php
public function role()  { return $this->belongsTo(\App\Models\Role::class); }

public function hasRole($roleName): bool {
    if (!$this->role) return false;
    return is_array($roleName) ? in_array($this->role->name, $roleName, true) : $this->role->name === $roleName;
}

public function hasPermission(string $permission): bool {
    return $this->role?->hasPermission($permission) ?? false;
}

public function isAdmin(): bool { return $this->hasRole('admin'); }
public function isKasir(): bool { return $this->hasRole('kasir'); }
public function isKitchenStaff(): bool { return $this->role?->isKitchenRole() && !$this->isAdmin(); }
public function handledCategoryIds() { return $this->role?->categories()->pluck('categories.id') ?? collect(); }
public function defaultRoute(): string {
    if ($this->isAdmin()) return route('home');
    if ($this->isKasir()) return route('cart.index');
    if ($this->isKitchenStaff()) return route('kitchen.index');
    return route('home');
}
```

### Langkah 3 — Register Middleware

**Untuk Laravel 11/12** — buka `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role'       => \App\Http\Middleware\CheckRole::class,
        'permission' => \App\Http\Middleware\CheckPermission::class,
    ]);
})
```

**Untuk Laravel 10 dan sebelumnya** — buka `app/Http/Kernel.php`, tambah di `$middlewareAliases`:

```php
protected $middlewareAliases = [
    // ... yang sudah ada ...
    'role'       => \App\Http\Middleware\CheckRole::class,
    'permission' => \App\Http\Middleware\CheckPermission::class,
];
```

### Langkah 4 — Tambah Routes Users

Edit `routes/web.php`, di dalam group `admin`, tambahkan:

```php
// Users management — ADMIN ONLY
Route::middleware('role:admin')->group(function () {
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
    Route::post('users/{user}/toggle-active', [
        \App\Http\Controllers\Admin\UserController::class, 'toggleActive'
    ])->name('users.toggle-active');
});
```

### Langkah 5 — Protect Existing Routes

Tambahkan middleware ke route yang perlu dibatasi. Contoh:

```php
// Products — butuh permission products.view
Route::resource('products', ProductController::class)
    ->middleware('permission:products.view');

// Orders — butuh orders.view
Route::resource('orders', OrderController::class)
    ->middleware('permission:orders.view');

// POS — hanya kasir + admin
Route::middleware('permission:pos.access')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    // ... dll
});

// Kitchen — butuh kitchen.view
Route::prefix('kitchen')->middleware('permission:kitchen.view')->name('kitchen.')->group(function () {
    // ...
});

// Tables management — admin only
Route::resource('tables', TableController::class)
    ->middleware('role:admin');

// Categories — admin only
Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class)
    ->middleware('role:admin');
```

### Langkah 6 — Update Sidebar (Role-Aware)

Lihat `rbac_addon/resources/views/layouts/_SIDEBAR_PATCH.blade.php` untuk template lengkap.

Intinya: wrap tiap menu dengan `@if(auth()->user()->hasPermission('...'))`:

```blade
@if(auth()->user()->hasPermission('products.view'))
  <li class="nav-item">
    <a href="{{ route('products.index') }}" class="nav-link">
      <i class="nav-icon fas fa-box"></i>
      <p>Products</p>
    </a>
  </li>
@endif

@if(auth()->user()->hasPermission('users.view'))
  <li class="nav-item">
    <a href="{{ route('users.index') }}" class="nav-link">
      <i class="nav-icon fas fa-users"></i>
      <p>Users</p>
    </a>
  </li>
@endif
```

### Langkah 7 — Login Redirect (Opsional)

Lihat `rbac_addon/app/Http/Controllers/Auth/_LOGIN_REDIRECT_PATCH.php`.

Kasir login → langsung ke `/admin/cart` (POS).
Dapur login → langsung ke `/admin/kitchen`.
Admin login → dashboard.

### Langkah 8 — Restart

```bash
sudo systemctl restart php8.4-fpm
```

---

## ✅ Test

### 1. Login Admin

Login pakai `admin@gmail.com` / `admin123`. Setelah login, buka `/admin/users` — harusnya muncul daftar user dengan Anda sebagai Admin.

### 2. Buat Staff Baru

1. Klik **Tambah User**
2. Isi:
   - Nama: Budi
   - Email: budi@cafe.com
   - Role: **Dapur Kopi / Barista**
   - Password: bebas (minimal 6 char)
3. Submit

### 3. Test Login Staff

1. Logout
2. Login pakai budi@cafe.com
3. Harusnya:
   - Auto-redirect ke `/admin/kitchen`
   - Sidebar cuma tampil menu "Kitchen Display"
   - Di Kitchen Display, hanya order yang ada item Kopi/Minuman yang muncul

### 4. Verifikasi Filter Kategori

Buat order dari HP customer yang isinya CUMA Makanan. Di Kitchen Display Budi (Dapur Kopi), order itu TIDAK boleh muncul. Kalau dia buka kitchen dari user Admin (logout dulu), order itu baru muncul.

---

## 🆘 Troubleshooting

| Error | Solusi |
|---|---|
| `Call to undefined method User::isAdmin()` | Langkah 2 belum selesai. Update User model |
| `Target class [role] does not exist` | Middleware belum di-register (Langkah 3) |
| Sidebar error `Call to method hasPermission() on null` | User lama tidak punya role. Login sebagai admin, assign role ke user tersebut di `/admin/users` |
| Dapur login tapi kitchen kosong (padahal ada order) | Produk di order tidak punya `category_id`. Set kategori produk di `/admin/products` |
| Tidak bisa edit user yang tidak punya role | Normal. Assign role dulu lewat form edit |

---

## 💡 Use Cases

**Scenario 1 — Cafe 3 Staff:**
- 1 Admin (owner)
- 1 Kasir (di depan)
- 1 Barista (role: Dapur Kopi)
- **Tidak perlu** dapur makanan terpisah — kalau ada order makanan, tetap muncul di kitchen display Admin.

**Scenario 2 — Cafe Besar:**
- 1 Admin
- 2 Kasir (shift pagi + siang)
- 2 Barista (role: Dapur Kopi)
- 2 Koki (role: Dapur Makanan + Dapur Dessert)
- Tiap station hanya lihat order yang relevan → tidak bingung

**Scenario 3 — Non-Aktifkan User:**
Staff resign? Buka `/admin/users`, klik ikon lock di baris user tersebut. User jadi nonaktif → tidak bisa login, tapi data history-nya tetap ada.

---

**Selamat! Cafe Anda sekarang punya sistem multi-user yang proper. 🎉**
