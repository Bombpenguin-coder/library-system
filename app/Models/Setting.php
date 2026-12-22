<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = static::getValue($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $group = 'general',
        ?string $description = null
    ): self {
        $attributes = [
            'value' => is_bool($value) ? ($value ? 'true' : 'false') : ($value === null ? null : (string) $value),
            'group' => $group,
        ];

        if ($description !== null) {
            $attributes['description'] = $description;
        }

        return static::query()->updateOrCreate(['key' => $key], $attributes);
    }
}