<?php

namespace Tests\Feature\Regression;

use App\Support\Brand;
use App\Support\PackagePrice;
use App\Support\PublicNap;
use App\Support\PublicSocialUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class AuditFindingRegressionTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seedSettings([
            'meta_title' => 'Website SEO Title',
            'meta_description' => 'Website SEO description for regression.',
            'homepage_seo_title' => 'Homepage SEO Title',
            'homepage_seo_description' => 'Homepage SEO description for regression.',
            'canonical_url' => 'https://frontend.test',
            'company_name' => 'Balaji Royal Events',
            'phone' => '+91-9672155556',
            'email' => 'balajievents19@gmail.com',
            'address' => 'Conflicting street address',
            'instagram' => 'https://instagram.com/',
            'google_analytics_id' => 'G-Z7BBNY3S93',
        ]);
        config(['seo.site_url' => 'https://frontend.test']);
    }

    public function test_ult_seo_001_website_and_homepage_seo_payloads_stay_separate(): void
    {
        $this->getJson('/api/seo')->assertOk()->assertJsonPath('data.meta.title', 'Website SEO Title');
        $this->getJson('/api/seo/resolve?type=home')->assertOk()->assertJsonPath('data.meta.title', 'Homepage SEO Title');
        $this->getJson('/api/seo')->assertOk()->assertJsonPath('data.meta.title', 'Website SEO Title');
    }

    public function test_ult_cnt_001_public_address_falls_back_to_city_when_streets_conflict(): void
    {
        $this->assertSame('Jhunjhunu, Rajasthan, India', PublicNap::publicAddress('Street A', 'Street B'));
    }

    public function test_ult_cnt_002_generic_social_urls_are_not_published(): void
    {
        $this->assertNull(PublicSocialUrl::sanitize('https://instagram.com/'));
        $this->getJson('/api/settings')->assertOk()->assertJsonPath('data.social.instagram', null);
    }

    public function test_ult_cnt_004_inconsistent_package_prices_are_enquiry_only(): void
    {
        $this->assertFalse(PackagePrice::isConsistent('Starting ₹13,99,999', '499999.00'));
        $this->assertSame('Enquire for Pricing', PackagePrice::publicLabel('Starting ₹13,99,999', '499999.00'));
    }

    public function test_ult_cnt_011_unconfirmed_jaipur_claim_is_rewritten(): void
    {
        $rewritten = Brand::rewrite('Jhunjhunu, Jaipur, Alsisar, Mandawa');
        $this->assertStringNotContainsString('Jaipur', (string) $rewritten);
    }

    public function test_ult_an_001_settings_can_publish_the_configured_ga4_id(): void
    {
        $this->getJson('/api/settings')->assertOk()->assertJsonPath('data.seo.google_analytics_id', 'G-Z7BBNY3S93');
    }

    public function test_ult_wip_001_room_events_require_authentication(): void
    {
        $this->getJson('/api/room-events')->assertUnauthorized();
    }

    public function test_official_contact_details_remain_published(): void
    {
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.company.name', 'Balaji Royal Events')
            ->assertJsonPath('data.contact.phone', '+91-9672155556')
            ->assertJsonPath('data.contact.email', 'balajievents19@gmail.com');
    }

    public function test_ult_seo_sitemap_and_robots_remain_reachable(): void
    {
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false);
    }

    public function test_ult_sec_001_csp_stays_report_only(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertHeader('Content-Security-Policy-Report-Only');
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
    }
}
