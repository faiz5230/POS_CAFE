<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, \App\Models\Product> $cart
 * @property-read int|null $cart_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, \App\Models\Purchase> $purchase
 * @property-read int|null $purchase_count
 * @property-read Collection<int, \App\Models\Product> $purchaseCart
 * @property-read int|null $purchase_cart_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereEmailVerifiedAt($value)
 * @method static Builder<static>|User whereFirstName($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereLastName($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User whereRememberToken($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role_id', 'is_active', 'must_change_password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
    ];

    public function cart()
    {
        return $this->belongsToMany(related: Product::class, table: 'user_cart')->withPivot('quantity');
    }

    public function purchase(): HasMany
    {
        return $this->hasMany(related: Purchase::class);
    }

    public function purchaseCart(): BelongsToMany
    {
        return $this->belongsToMany(related: Product::class, table: 'user_purchase_cart')
            ->withPivot(['quantity', 'purchase_price'])
            ->withTimestamps();
    }

    public function getFullname(): string
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function getAvatar(): string
    {
        return 'https://www.gravatar.com/avatar/' . md5($this->email);
    }
    public function role()
    {
        return $this->belongsTo(\App\Models\Role::class);
    }

    public function hasRole($roleName): bool
    {
    if (!$this->role) return false;
       return is_array($roleName)
        ? in_array($this->role->name, $roleName, true)
        : $this->role->name === $roleName;
    }

    public function hasPermission(string $permission): bool
    {
       return $this->role?->hasPermission($permission) ?? false;
    }

    public function isAdmin(): bool { return $this->hasRole('admin'); }
    public function isKasir(): bool { return $this->hasRole('kasir'); }
    public function isKitchenStaff(): bool
    {
        return $this->role?->isKitchenRole() && !$this->isAdmin();
    }

    public function handledCategoryIds()
    {
        return $this->role ? $this->role->categories()->pluck('categories.id') : collect();
    }

    public function defaultRoute(): string
    {
        if ($this->isAdmin()) return route('home');
        if ($this->isKasir()) return route('cart.index');
        if ($this->isKitchenStaff()) return route('kitchen.index');
        return route('home');
    }
}
