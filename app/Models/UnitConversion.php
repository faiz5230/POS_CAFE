<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitConversion extends Model
{
    protected $fillable = [
        'unit_code', 'unit_name', 'base_unit', 'factor', 'group', 'is_active',
    ];

    protected $casts = [
        'factor'    => 'decimal:6',
        'is_active' => 'boolean',
    ];

    public const GROUP_WEIGHT = 'weight';
    public const GROUP_VOLUME = 'volume';
    public const GROUP_COUNT  = 'count';

    /**
     * Convert qty dari unit ini ke base unit.
     * Contoh: 0.5 ons → 50 gram (factor 100)
     */
    public function toBase(float $quantity): float
    {
        return $quantity * (float) $this->factor;
    }

    /**
     * Convert qty dari base unit ke unit ini.
     * Contoh: 50 gram → 0.5 ons
     */
    public function fromBase(float $quantityBase): float
    {
        if ($this->factor == 0) return 0;
        return $quantityBase / (float) $this->factor;
    }

    /**
     * Cek apakah dua unit kompatibel (group sama).
     * kg vs gr → kompatibel (sama-sama weight)
     * kg vs liter → tidak kompatibel
     */
    public static function areCompatible(string $unitA, string $unitB): bool
    {
        $a = self::where('unit_code', $unitA)->first();
        $b = self::where('unit_code', $unitB)->first();
        if (!$a || !$b) return false;
        return $a->group === $b->group;
    }

    /**
     * Cached lookup map.
     */
    public static function getMap(): \Illuminate\Support\Collection
    {
        return cache()->remember('unit_conversions_map', now()->addHour(), function () {
            return self::where('is_active', true)->get()->keyBy('unit_code');
        });
    }

    public static function clearCache(): void
    {
        cache()->forget('unit_conversions_map');
    }
}
