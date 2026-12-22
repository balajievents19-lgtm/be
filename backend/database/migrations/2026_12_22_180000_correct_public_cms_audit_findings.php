<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $officialPhone = '+91-9672155556';
        $officialLocal = '9672155556';

        if (Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'canonical_url')) {
            DB::table('blog_posts')
                ->whereNotNull('canonical_url')
                ->orderBy('id')
                ->each(function (object $post): void {
                    $host = parse_url((string) $post->canonical_url, PHP_URL_HOST);
                    $path = parse_url((string) $post->canonical_url, PHP_URL_PATH) ?: '';
                    $expected = '/blog/'.$post->slug;

                    if (! is_string($host) || strcasecmp($host, 'www.balajiroyalevents.com') !== 0 || rtrim($path, '/') !== $expected) {
                        DB::table('blog_posts')->where('id', $post->id)->update([
                            'canonical_url' => 'https://www.balajiroyalevents.com'.$expected,
                        ]);
                    }
                });
        }

        if (Schema::hasTable('event_overviews') && Schema::hasTable('services')) {
            $publishedQuery = DB::table('services')->where('status', true);
            if (Schema::hasColumn('services', 'deleted_at')) {
                $publishedQuery->whereNull('deleted_at');
            }
            $published = $publishedQuery->pluck('slug')->all();

            DB::table('event_overviews')
                ->whereNotNull('link_url')
                ->orderBy('id')
                ->each(function (object $row) use ($published): void {
                    if (! preg_match('#^/services/([^/]+)/?$#', (string) $row->link_url, $matches)) {
                        return;
                    }

                    if (! in_array($matches[1], $published, true)) {
                        DB::table('event_overviews')->where('id', $row->id)->update([
                            'link_url' => '/services',
                        ]);
                    }
                });
        }

        if (Schema::hasTable('faqs')) {
            DB::table('faqs')->orderBy('id')->each(function (object $faq) use ($officialPhone): void {
                $answer = (string) $faq->answer;
                $updated = str_replace(
                    ['+91-9462577065', '+91 9462577065', '9462577065'],
                    [$officialPhone, $officialPhone, $officialPhone],
                    $answer
                );

                if ($updated !== $answer) {
                    DB::table('faqs')->where('id', $faq->id)->update(['answer' => $updated]);
                }
            });
        }

        if (Schema::hasTable('office_locations')) {
            DB::table('office_locations')
                ->where(function ($query): void {
                    $query->where('phone', 'like', '%9462577065%');
                })
                ->update(['phone' => $officialPhone]);
        }

        if (Schema::hasTable('settings')) {
            $settings = DB::table('settings')->orderBy('id')->first();
            if ($settings) {
                $updates = [];

                foreach (['phone', 'whatsapp', 'emergency_contact', 'alternate_phone'] as $column) {
                    if (! Schema::hasColumn('settings', $column)) {
                        continue;
                    }

                    $value = (string) ($settings->{$column} ?? '');
                    if ($value !== '' && str_contains(preg_replace('/\D+/', '', $value) ?? '', '9462577065')) {
                        $updates[$column] = $column === 'alternate_phone' ? null : $officialPhone;
                    }
                }

                if ($updates !== []) {
                    DB::table('settings')->where('id', $settings->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('gallery_items') && Schema::hasColumn('gallery_items', 'alt_text')) {
            DB::table('gallery_items')
                ->where(function ($query): void {
                    $query->whereNull('alt_text')->orWhere('alt_text', '');
                })
                ->whereNotNull('title')
                ->where('title', '!=', '')
                ->update([
                    'alt_text' => DB::raw('title'),
                ]);
        }

        unset($officialLocal);
    }

    public function down(): void
    {
        // Content corrections are not reversed automatically.
    }
};
