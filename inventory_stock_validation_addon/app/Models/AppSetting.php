<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'label', 'description'];

    /**
     * Get setting value with type casting.
     */
    public static function get(string $key, $default = null)
    {
        $cached = cache()->remember("app_setting:{$key}", now()->addHour(), function () use ($key) {
            return self::where('key', $key)->first();
        });

        if (!$cached) return $default;
        return self::castValue($cached->value, $cached->type);
    }

    /**
     * Set setting value.
     */
    public static function set(string $key, $value): void
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? json_encode($value) : (string) $value);
        self::where('key', $key)->update(['value' => $stored]);
        cache()->forget("app_setting:{$key}");
    }

    private static function castValue($value, string $type)
    {
        return match($type) {
            'boolean' => $value === '1' || $value === 'true' || $value === true,
            'integer' => (int) $value,
            'json'    => json_decode($value, true),
            default   => $value,
        };
    }
}
