<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $cached = Cache::get('setting.'.$key, '__missing__');

        if ($cached !== '__missing__') {
            return $cached ?? $default;
        }

        $value = static::query()->where('key', $key)->value('value');

        if ($value !== null) {
            Cache::put('setting.'.$key, $value, 3600);
        }

        return $value ?? $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        $setting = static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget('setting.'.$key);

        return $setting;
    }
}
