<?php

use App\Models\Setting;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $setting = Setting::query()->first();
        if ($setting !== null) {
            $setting->forceFill([
                'homepage_seo_title' => 'Wedding Planner & Event Management in Jhunjhunu | Balaji Royal Events',
            ])->save();
        }

        ContentCache::flushAll();
    }

    public function down(): void
    {
        // Homepage SEO copy is additive public content; previous CMS values are not restored automatically.
    }
};
