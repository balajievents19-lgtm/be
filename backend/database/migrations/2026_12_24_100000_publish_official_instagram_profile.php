<?php

use App\Models\Setting;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const INSTAGRAM = 'https://www.instagram.com/balajieventjjn/';

    public function up(): void
    {
        $setting = Setting::query()->first();

        if ($setting === null) {
            return;
        }

        if (filled($setting->instagram)) {
            return;
        }

        $setting->forceFill([
            'instagram' => self::INSTAGRAM,
        ])->save();

        ContentCache::flushAll();
    }

    public function down(): void
    {
        $setting = Setting::query()->first();

        if ($setting === null || $setting->instagram !== self::INSTAGRAM) {
            return;
        }

        $setting->forceFill([
            'instagram' => null,
        ])->save();

        ContentCache::flushAll();
    }
};
