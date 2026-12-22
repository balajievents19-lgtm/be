<?php

namespace Tests\Feature;

use App\Filament\Pages\Analytics\LiveVisitors;
use App\Filament\Pages\Analytics\VisitorReports;
use App\Filament\Pages\Analytics\WebsiteOverview;
use App\Models\AnalyticsPageView;
use App\Models\AnalyticsSession;
use App\Models\AnalyticsVisitor;
use App\Models\User;
use App\Support\Rbac\AdminModules;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RBACSeeder::class);
    }

    public function test_collect_creates_anonymous_visitor_session_and_page_view(): void
    {
        $visitor = (string) Str::uuid();
        $session = (string) Str::uuid();

        $this->postJson('/api/analytics/collect', [
            'visitor_uuid' => $visitor,
            'session_uuid' => $session,
            'event' => 'page_view',
            'path' => '/gallery',
            'title' => 'Gallery',
            'referrer' => 'https://www.google.com/search?q=balaji',
        ], [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('analytics_visitors', ['uuid' => $visitor]);
        $this->assertDatabaseHas('analytics_sessions', [
            'uuid' => $session,
            'current_path' => '/gallery',
            'referrer_domain' => 'www.google.com',
            'device_type' => 'Desktop',
            'browser' => 'Chrome',
            'operating_system' => 'Windows',
        ]);
        $this->assertSame(1, AnalyticsPageView::query()->count());
        $this->assertFalse(Schema::hasColumn('analytics_visitors', 'ip_address'));
        $this->assertFalse(Schema::hasColumn('analytics_sessions', 'ip_address'));
    }

    public function test_duplicate_page_views_and_sessions_are_not_created(): void
    {
        $payload = [
            'visitor_uuid' => (string) Str::uuid(),
            'session_uuid' => (string) Str::uuid(),
            'event' => 'page_view',
            'path' => '/about',
            'title' => 'About',
        ];

        $this->postJson('/api/analytics/collect', $payload)->assertOk();
        $this->postJson('/api/analytics/collect', $payload)->assertOk();

        $this->assertSame(1, AnalyticsVisitor::query()->count());
        $this->assertSame(1, AnalyticsSession::query()->count());
        $this->assertSame(1, AnalyticsPageView::query()->count());
    }

    public function test_heartbeat_updates_activity_without_creating_a_page_view(): void
    {
        $payload = [
            'visitor_uuid' => (string) Str::uuid(),
            'session_uuid' => (string) Str::uuid(),
            'event' => 'page_view',
            'path' => '/',
            'title' => 'Home',
        ];

        $this->postJson('/api/analytics/collect', $payload)->assertOk();
        $this->travel(20)->seconds();

        $this->postJson('/api/analytics/collect', [
            ...$payload,
            'event' => 'heartbeat',
        ])->assertOk();

        $this->assertSame(1, AnalyticsPageView::query()->count());
        $this->assertTrue(AnalyticsSession::query()->first()?->isOnline());
    }

    public function test_admin_paths_are_not_tracked(): void
    {
        $this->postJson('/api/analytics/collect', [
            'visitor_uuid' => (string) Str::uuid(),
            'session_uuid' => (string) Str::uuid(),
            'event' => 'page_view',
            'path' => '/admin/login',
            'title' => 'Admin',
        ])->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertSame(0, AnalyticsVisitor::query()->count());
    }

    public function test_authenticated_admin_collect_is_ignored(): void
    {
        $admin = User::factory()->create(['email' => 'analytics.admin.collect@balaji.test']);
        $admin->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        $this->actingAs($admin)->postJson('/api/analytics/collect', [
            'visitor_uuid' => (string) Str::uuid(),
            'session_uuid' => (string) Str::uuid(),
            'event' => 'page_view',
            'path' => '/',
            'title' => 'Home',
        ])->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertSame(0, AnalyticsVisitor::query()->count());
    }

    public function test_collect_rejects_invalid_payloads(): void
    {
        $this->postJson('/api/analytics/collect', [
            'visitor_uuid' => 'not-a-uuid',
            'session_uuid' => (string) Str::uuid(),
            'event' => 'page_view',
            'path' => 'gallery',
        ])->assertUnprocessable();
    }

    public function test_analytics_pages_and_admin_apis_require_authorization(): void
    {
        $this->get(LiveVisitors::getUrl())->assertRedirect();
        $this->getJson('/api/admin/analytics/live')->assertUnauthorized();

        $content = User::factory()->create(['email' => 'analytics.content@balaji.test']);
        $content->assignRole(AdminModules::ROLE_CONTENT_MANAGER);

        $this->actingAs($content);
        $this->assertFalse(LiveVisitors::canAccess());
        $this->assertFalse(WebsiteOverview::canAccess());
        $this->assertFalse(VisitorReports::canAccess());
        $this->getJson('/api/admin/analytics/live')->assertForbidden();
        $this->get(LiveVisitors::getUrl())->assertForbidden();

        $super = User::factory()->create(['email' => 'analytics.super@balaji.test']);
        $super->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        $this->actingAs($super);
        $this->assertTrue(LiveVisitors::canAccess());
        $this->get(LiveVisitors::getUrl())->assertOk();
        $this->get(WebsiteOverview::getUrl())->assertOk();
        $this->get(VisitorReports::getUrl())->assertOk();
        $this->getJson('/api/admin/analytics/live')->assertOk()->assertJsonPath('source', 'first-party');
        $this->getJson('/api/admin/analytics/overview')->assertOk();
        $this->getJson('/api/admin/analytics/reports?type=daily')->assertOk();
    }

    public function test_prune_command_deletes_expired_analytics_rows(): void
    {
        $visitor = AnalyticsVisitor::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_seen_at' => now()->subDays(120),
            'last_seen_at' => now()->subDays(120),
        ]);

        $session = AnalyticsSession::query()->create([
            'uuid' => (string) Str::uuid(),
            'analytics_visitor_id' => $visitor->id,
            'started_at' => now()->subDays(120),
            'last_activity_at' => now()->subDays(120),
            'current_path' => '/',
            'page_view_count' => 1,
            'duration_seconds' => 10,
        ]);

        AnalyticsPageView::query()->create([
            'analytics_session_id' => $session->id,
            'analytics_visitor_id' => $visitor->id,
            'path' => '/',
            'entered_at' => now()->subDays(120),
            'last_seen_at' => now()->subDays(120),
            'duration_seconds' => 10,
            'sequence' => 1,
        ]);

        Artisan::call('analytics:prune');

        $this->assertSame(0, AnalyticsPageView::query()->count());
        $this->assertSame(0, AnalyticsSession::query()->count());
        $this->assertSame(0, AnalyticsVisitor::query()->count());
    }
}
