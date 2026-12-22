<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gallery_items')) {
            DB::table('gallery_items')
                ->where('title', 'like', 'Title:%')
                ->orderBy('id')
                ->each(function (object $item): void {
                    $title = preg_replace('/^Title:\s*/i', '', (string) $item->title) ?? (string) $item->title;
                    if ($title !== '' && $title !== $item->title) {
                        DB::table('gallery_items')->where('id', $item->id)->update(['title' => $title]);
                    }
                });
        }

        if (Schema::hasTable('gallery_categories')) {
            $category = DB::table('gallery_categories')->where('slug', 'sfx-effects-entry')->first();
            if ($category && is_string($category->description)) {
                $description = preg_replace('/\s*,\s*/', ', ', $category->description) ?? $category->description;
                $description = preg_replace('/\s{2,}/', ' ', $description) ?? $description;
                if ($description !== $category->description) {
                    DB::table('gallery_categories')->where('id', $category->id)->update([
                        'description' => $description,
                    ]);
                }
            }
        }

        if (Schema::hasTable('faqs')) {
            DB::table('faqs')->orderBy('id')->each(function (object $faq): void {
                $answer = (string) $faq->answer;
                $updated = str_ireplace(
                    'Jhunjhunu, Mandawa, Alsisar, Jaipur and nearby areas',
                    'Jhunjhunu, Mandawa, Alsisar, Khetri and nearby areas',
                    $answer
                );
                if ($updated !== $answer) {
                    DB::table('faqs')->where('id', $faq->id)->update(['answer' => $updated]);
                }
            });
        }
    }

    public function down(): void
    {
        // Content corrections are intentionally not reversed automatically.
    }
};
