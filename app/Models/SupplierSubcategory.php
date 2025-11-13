<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupplierSubcategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_category_id', 'name', 'slug', 'icon',
        'kitchen_category_id', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $sub) {
            if (empty($sub->slug)) {
                $sub->slug = Str::slug($sub->name);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SupplierCategory::class, 'supplier_category_id');
    }

    public function kitchenCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'kitchen_category_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierItem::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
