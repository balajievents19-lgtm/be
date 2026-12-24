<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_settings_returns_singleton_payload(): void
    {
        $this->seedSettings([
            'email' => 'hello@balaji.test',
            'phone' => '+91 90000 00000',
        ]);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.company.name', 'Balaji Royal Events')
            ->assertJsonPath('data.contact.email', 'hello@balaji.test')
            ->assertJsonStructure([
                'data' => [
                    'company',
                    'about',
                    'brand',
                    'contact',
                    'social',
                    'seo',
                    'footer',
                ],
            ]);
    }

    public function test_settings_rewrites_outdated_company_name(): void
    {
        $this->seedSettings([
            'company_name' => 'Balaji Events',
        ]);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.company.name', 'Balaji Royal Events');
    }

    public function test_settings_hide_generic_social_homepages(): void
    {
        $this->seedSettings([
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://www.instagram.com/balajieventjjn/',
        ]);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.social.facebook', null)
            ->assertJsonPath('data.social.instagram', 'https://www.instagram.com/balajieventjjn/');
    }

    public function test_official_instagram_is_published_when_the_cms_field_is_empty(): void
    {
        $this->seedSettings(['instagram' => null]);

        $migration = include database_path('migrations/2026_12_24_100000_publish_official_instagram_profile.php');
        $migration->up();

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.social.instagram', 'https://www.instagram.com/balajieventjjn/');
    }
}
