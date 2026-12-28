<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_posts') && ! Schema::hasColumn('blog_posts', 'focus_keyword')) {
            Schema::table('blog_posts', function (Blueprint $table): void {
                $table->string('focus_keyword', 120)->nullable()->after('seo_keywords');
            });
        }

        if (! Schema::hasTable('redirects')) {
            return;
        }

        $now = now();
        foreach ([
            '/services/birthday-celebration' => 'Legacy birthday celebration URL now maps to the services listing.',
            '/services/birthday' => 'Legacy birthday URL now maps to the services listing.',
        ] as $from => $notes) {
            DB::table('redirects')->updateOrInsert(
                ['from_path' => $from],
                [
                    'to_url' => '/services',
                    'status_code' => 301,
                    'status' => true,
                    'is_visible' => true,
                    'notes' => $notes,
                    'sort_order' => 2,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'focus_keyword')) {
            Schema::table('blog_posts', function (Blueprint $table): void {
                $table->dropColumn('focus_keyword');
            });
        }

        if (! Schema::hasTable('redirects')) {
            return;
        }

        DB::table('redirects')
            ->whereIn('from_path', ['/services/birthday-celebration', '/services/birthday'])
            ->where('to_url', '/services')
            ->delete();
    }
};
