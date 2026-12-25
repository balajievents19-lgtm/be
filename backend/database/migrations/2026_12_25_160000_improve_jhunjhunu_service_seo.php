<?php

use App\Models\Service;
use App\Models\Setting;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * @var array<string, array{seo_title: string, seo_description: string}>
     */
    private const SERVICES = [
        'wedding-planning' => [
            'seo_title' => 'Wedding Planner in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'Plan a wedding in Jhunjhunu, Mandawa or Alsisar with Balaji Royal Events. Share your dates and venue for planning, décor and event-day coordination.',
        ],
        'wedding-decor-design' => [
            'seo_title' => 'Wedding Decoration in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'Wedding decoration and royal venue styling in Jhunjhunu, Mandawa and Alsisar, including stage, floral, mandap and reception décor.',
        ],
        'dj-sound-entertainment' => [
            'seo_title' => 'DJ Sound and Entertainment in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'DJ, sound and wedding entertainment in Jhunjhunu, Mandawa and Alsisar for sangeet, reception and family celebrations.',
        ],
        'catering-live-counters' => [
            'seo_title' => 'Catering Services in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'Wedding catering and live counters in Jhunjhunu, Mandawa and Alsisar for weddings and family celebrations.',
        ],
        'stage-lighting-led' => [
            'seo_title' => 'Stage Lighting and LED in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'Wedding stage, lighting and LED setup in Jhunjhunu, Mandawa and Alsisar for receptions and celebration venues.',
        ],
        'tent-mandap-venue-setup' => [
            'seo_title' => 'Tent and Mandap Setup in Jhunjhunu | Balaji Royal Events',
            'seo_description' => 'Tent, mandap and venue setup for weddings in Jhunjhunu, Mandawa, Alsisar Mahal and nearby Rajasthan destinations.',
        ],
    ];

    public function up(): void
    {
        foreach (self::SERVICES as $slug => $seo) {
            Service::query()->where('slug', $slug)->update($seo);
        }

        $setting = Setting::query()->first();
        if ($setting !== null) {
            $setting->forceFill([
                'homepage_seo_title' => 'Wedding Planner in Jhunjhunu | Balaji Royal Events',
                'homepage_seo_description' => 'Balaji Royal Events plans weddings and celebrations in Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan, with décor, tent setup, catering and entertainment.',
            ])->save();
        }

        ContentCache::flushAll();
    }

    public function down(): void
    {
        // SEO copy is additive public content; previous CMS values are not restored automatically.
    }
};
