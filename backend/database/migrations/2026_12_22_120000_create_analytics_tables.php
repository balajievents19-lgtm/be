<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_visitors', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->index('last_seen_at');
        });

        Schema::create('analytics_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('analytics_visitor_id')->constrained('analytics_visitors')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('last_activity_at');
            $table->string('current_path', 500)->nullable();
            $table->string('current_title', 200)->nullable();
            $table->string('referrer_domain', 190)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('operating_system', 40)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->unsignedInteger('page_view_count')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamps();

            $table->index('last_activity_at');
            $table->index('started_at');
            $table->index(['started_at', 'analytics_visitor_id']);
        });

        Schema::create('analytics_page_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('analytics_session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $table->foreignId('analytics_visitor_id')->constrained('analytics_visitors')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('title', 200)->nullable();
            $table->timestamp('entered_at');
            $table->timestamp('last_seen_at');
            $table->timestamp('left_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('sequence')->default(1);
            $table->timestamps();

            $table->index(['analytics_session_id', 'entered_at']);
            $table->index('entered_at');
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_page_views');
        Schema::dropIfExists('analytics_sessions');
        Schema::dropIfExists('analytics_visitors');
    }
};
