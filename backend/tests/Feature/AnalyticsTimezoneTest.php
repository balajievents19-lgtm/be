<?php

namespace Tests\Feature;

use App\Enums\ContactInquiryPriority;
use App\Enums\ContactInquiryStatus;
use App\Filament\Pages\Analytics\VisitorReports;
use App\Filament\Pages\Analytics\WebsiteOverview;
use App\Models\AnalyticsPageView;
use App\Models\AnalyticsSession;
use App\Models\AnalyticsVisitor;
use App\Models\ContactInquiry;
use App\Models\User;
use App\Support\Admin\LeadDashboardMetrics;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Analytics\AnalyticsQueryService;
use App\Support\LeadsCsvExporter;
use App\Support\Rbac\AdminModules;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RBACSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-23 19:05:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_utc_midnight_boundary_belongs_to_the_indian_calendar_day(): void
    {
        $this->assertSame('Asia/Kolkata', AnalyticsClock::TIMEZONE);
        $this->assertSame('2026-12-24', AnalyticsClock::today());
        $this->assertSame('2026-12-23 18:30:00', AnalyticsClock::todayStartUtc()->format('Y-m-d H:i:s'));

        $utc = Carbon::parse('2026-12-23 19:00:00', 'UTC');
        $this->assertSame('24 Dec 2026 00:30 IST', AnalyticsClock::format($utc));
        $this->assertSame('2026-12-24 00:30', AnalyticsClock::csvDateTime($utc));
        $this->assertSame('2026-12-24', AnalyticsClock::istDate($utc));
    }

    public function test_today_and_yesterday_use_indian_standard_time(): void
    {
        $this->recordVisit('2026-12-23 19:00:00', '/today-ist');
        $this->recordVisit('2026-12-23 18:00:00', '/yesterday-ist');

        $summary = app(AnalyticsQueryService::class)->liveSummary();
        $this->assertSame(1, $summary['page_views_today']);
        $this->assertSame(1, $summary['unique_visitors_today']);

        $today = app(AnalyticsQueryService::class)->overview('2026-12-24', '2026-12-24');
        $this->assertSame('2026-12-24', $today['from']);
        $this->assertSame('2026-12-24', $today['to']);
        $this->assertSame(1, $today['page_views']);
        $this->assertSame('2026-12-24', $today['daily_trends'][0]->day);
        $this->assertSame('2026-12-24 00:00', $today['hourly_trends'][0]->hour);

        $yesterday = app(AnalyticsQueryService::class)->overview('2026-12-23', '2026-12-23');
        $this->assertSame(1, $yesterday['page_views']);
        $this->assertSame('2026-12-23', $yesterday['daily_trends'][0]->day);
    }

    public function test_custom_weekly_and_monthly_ranges_group_in_ist(): void
    {
        $this->recordVisit('2026-12-23 19:00:00', '/boundary');
        $this->recordVisit('2026-11-30 19:00:00', '/month-boundary');

        $service = app(AnalyticsQueryService::class);

        $custom = $service->reportRows('daily', '2026-12-24', '2026-12-24');
        $this->assertCount(1, $custom);
        $this->assertSame('2026-12-24', $custom[0]->period);

        $hourly = $service->reportRows('hourly', '2026-12-24', '2026-12-24');
        $this->assertSame('2026-12-24 00:00', $hourly[0]->period);

        $weekly = $service->reportRows('weekly', '2026-12-21', '2026-12-27');
        $this->assertNotEmpty($weekly);
        $this->assertTrue($weekly->contains(fn (object $row): bool => str_contains((string) $row->period, '2026')));

        $monthly = $service->reportRows('monthly', '2026-12-01', '2026-12-31');
        $this->assertTrue($monthly->contains(fn (object $row): bool => $row->period === '2026-12'));
        $this->assertFalse($monthly->contains(fn (object $row): bool => $row->period === '2026-11'));

        $december = $service->overview('2026-12-01', '2026-12-31');
        $this->assertSame(2, $december['page_views']);
    }

    public function test_overview_pages_and_csv_export_use_ist_dates(): void
    {
        $admin = User::factory()->create(['email' => 'analytics.ist@balaji.test']);
        $admin->assignRole(AdminModules::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);

        $this->recordVisit('2026-12-23 19:00:00', '/export-ist');

        Livewire::test(WebsiteOverview::class)
            ->assertSuccessful()
            ->assertSet('toDate', '2026-12-24')
            ->assertSee('Daily visitor trends (IST)')
            ->assertSee('Hourly visitor trends (IST)');

        Livewire::test(VisitorReports::class)
            ->assertSuccessful()
            ->assertSet('toDate', '2026-12-24')
            ->set('fromDate', '2026-12-24')
            ->set('toDate', '2026-12-24')
            ->assertSee('2026-12-24')
            ->call('exportCsv')
            ->assertFileDownloaded();

        $rows = app(AnalyticsQueryService::class)->reportRows('daily', '2026-12-24', '2026-12-24');
        $this->assertSame('2026-12-24', $rows[0]->period);
    }

    public function test_enquiry_dashboard_and_csv_export_use_ist(): void
    {
        $todayLead = ContactInquiry::query()->create([
            'name' => 'IST Lead',
            'mobile' => '9000000600',
            'email' => 'ist.lead@example.test',
            'subject' => 'Wedding enquiry',
            'message' => 'Need planning after midnight IST.',
            'service_interested' => 'Wedding Planning',
            'source' => 'contact_page',
            'status' => ContactInquiryStatus::New,
            'priority' => ContactInquiryPriority::Medium,
            'follow_up_at' => Carbon::parse('2026-12-23 19:30:00', 'UTC'),
        ]);
        $todayLead->forceFill([
            'created_at' => Carbon::parse('2026-12-23 19:00:00', 'UTC'),
            'updated_at' => Carbon::parse('2026-12-23 19:00:00', 'UTC'),
        ])->save();

        $previousLead = ContactInquiry::query()->create([
            'name' => 'Previous IST Day',
            'mobile' => '9000000601',
            'email' => 'prev.lead@example.test',
            'subject' => 'Wedding enquiry',
            'message' => 'Earlier UTC evening.',
            'service_interested' => 'Wedding Planning',
            'source' => 'contact_page',
            'status' => ContactInquiryStatus::New,
            'priority' => ContactInquiryPriority::Medium,
        ]);
        $previousLead->forceFill([
            'created_at' => Carbon::parse('2026-12-23 18:00:00', 'UTC'),
            'updated_at' => Carbon::parse('2026-12-23 18:00:00', 'UTC'),
        ])->save();

        $today = new LeadDashboardMetrics(LeadDashboardMetrics::PERIOD_TODAY);
        $this->assertSame(1, $today->periodQuery()->count());
        $this->assertSame('IST Lead', $today->periodQuery()->first()?->name);

        $csv = LeadsCsvExporter::toCsv(ContactInquiry::query()->where('name', 'IST Lead')->get());
        $this->assertStringContainsString('2026-12-24 00:30', $csv);
        $this->assertStringContainsString('2026-12-24 01:00', $csv);
        $this->assertStringNotContainsString('2026-12-23 19:00', $csv);
    }

    private function recordVisit(string $utc, string $path): void
    {
        $at = Carbon::parse($utc, 'UTC');

        $visitor = AnalyticsVisitor::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_seen_at' => $at,
            'last_seen_at' => $at,
        ]);

        $session = AnalyticsSession::query()->create([
            'uuid' => (string) Str::uuid(),
            'analytics_visitor_id' => $visitor->id,
            'started_at' => $at,
            'last_activity_at' => $at,
            'current_path' => $path,
            'page_view_count' => 1,
            'duration_seconds' => 12,
            'device_type' => 'Desktop',
        ]);

        AnalyticsPageView::query()->create([
            'analytics_session_id' => $session->id,
            'analytics_visitor_id' => $visitor->id,
            'path' => $path,
            'title' => 'IST test',
            'entered_at' => $at,
            'last_seen_at' => $at,
            'duration_seconds' => 12,
            'sequence' => 1,
        ]);
    }
}
