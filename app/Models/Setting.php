<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'shop_settings';

    /**
     * All settings as key => value. Returns [] before the settings table
     * exists (fresh install / mid-migration) so layouts never crash.
     */
    public static function allCached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];
        }
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    /** Seed defaults without overwriting values the admin already changed. */
    public static function seedDefaults(array $defaults): void
    {
        foreach ($defaults as $key => $value) {
            static::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
