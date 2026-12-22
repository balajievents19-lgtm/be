<?php

namespace Tests\Feature;

use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class PublicOldPhoneMigrationTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seedSettings();
    }

    public function test_remaining_cms_migration_replaces_public_team_phone(): void
    {
        $member = TeamMember::query()->create([
            'name' => 'Site Contact',
            'role' => 'Director',
            'bio' => 'Call 9462577065 for bookings.',
            'phone' => '9462577065',
            'email' => 'balajievents19@gmail.com',
            'status' => true,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $migration = require database_path('migrations/2026_12_22_181000_replace_old_phone_in_remaining_cms_tables.php');
        $migration->up();

        $member->refresh();

        $this->assertSame('9672155556', $member->phone);
        $this->assertSame('Call 9672155556 for bookings.', $member->bio);

        Cache::flush();

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('data.team_members.0.phone', '9672155556')
            ->assertJsonMissing(['phone' => '9462577065']);
    }
}
