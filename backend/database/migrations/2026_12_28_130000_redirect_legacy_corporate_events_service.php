<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        $now = now();

        DB::table('redirects')->updateOrInsert(
            ['from_path' => '/services/corporate-events'],
            [
                'to_url' => '/services',
                'status_code' => 301,
                'status' => true,
                'is_visible' => true,
                'notes' => 'Legacy corporate events URL now maps to the services listing.',
                'sort_order' => 1,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        DB::table('redirects')
            ->where('from_path', '/services/corporate-events')
            ->where('to_url', '/services')
            ->delete();
    }
};
