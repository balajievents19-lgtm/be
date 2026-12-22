<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            '919462577065' => '919672155556',
            '+91-9462577065' => '+91-9672155556',
            '+91 9462577065' => '+91 9672155556',
            '9462577065' => '9672155556',
        ];

        $tables = [
            'team_members',
            'testimonials',
            'hero_slides',
            'service_packages',
            'event_overviews',
            'statistics',
            'gallery_items',
            'gallery_categories',
            'homepage_sections',
            'redirects',
            'pages',
            'blog_categories',
            'faq_categories',
            'service_categories',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);

            DB::table($table)->orderBy('id')->each(function (object $row) use ($table, $columns, $replacements): void {
                $updates = [];

                foreach ($columns as $column) {
                    if (in_array($column, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                        continue;
                    }

                    $value = $row->{$column} ?? null;
                    if (! is_string($value) || $value === '') {
                        continue;
                    }

                    $updated = str_replace(array_keys($replacements), array_values($replacements), $value);
                    if ($updated !== $value) {
                        $updates[$column] = $updated;
                    }
                }

                if ($updates !== []) {
                    DB::table($table)->where('id', $row->id)->update($updates);
                }
            });
        }
    }

    public function down(): void
    {
        // Public contact corrections are not reversed automatically.
    }
};
