<?php

namespace Tests\Feature\Api;

use App\Enums\RedirectStatusCode;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_redirects_lists_active_rules_only(): void
    {
        Redirect::query()->updateOrCreate(
            ['from_path' => '/services/corporate-events'],
            [
                'to_url' => '/services',
                'status_code' => RedirectStatusCode::Permanent,
                'status' => true,
                'is_visible' => true,
                'sort_order' => 1,
            ]
        );

        Redirect::query()->create([
            'from_path' => '/hidden-old',
            'to_url' => '/',
            'status_code' => RedirectStatusCode::Permanent,
            'status' => false,
            'is_visible' => true,
            'sort_order' => 2,
        ]);

        $response = $this->getJson('/api/redirects')
            ->assertOk()
            ->assertJsonFragment([
                'from_path' => '/services/corporate-events',
                'to_url' => '/services',
                'status_code' => 301,
            ])
            ->assertJsonFragment([
                'from_path' => '/services/birthday-celebration',
                'to_url' => '/services',
                'status_code' => 301,
            ])
            ->assertJsonFragment([
                'from_path' => '/services/birthday',
                'to_url' => '/services',
                'status_code' => 301,
            ]);

        $paths = collect($response->json('data'))->pluck('from_path');
        $this->assertFalse($paths->contains('/hidden-old'));
    }
}
