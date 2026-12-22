<?php

namespace Tests\Feature\Api;

use App\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class ServicePackageApiTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seedSettings();
    }

    public function test_inconsistent_package_prices_are_not_published(): void
    {
        ServicePackage::query()->create([
            'name' => 'Royal Wedding Package — Alsisar',
            'slug' => 'royal-wedding-package-alsisar',
            'price_label' => 'Starting ₹13,99,999',
            'price_amount' => 499999,
            'currency' => 'INR',
            'status' => true,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/service-packages')
            ->assertOk()
            ->assertJsonPath('data.0.price_label', 'Enquire for Pricing')
            ->assertJsonPath('data.0.price_amount', null);
    }

    public function test_consistent_package_prices_remain_public(): void
    {
        ServicePackage::query()->create([
            'name' => 'Approved Package',
            'slug' => 'approved-package',
            'price_label' => 'Starting ₹4,99,999',
            'price_amount' => 499999,
            'currency' => 'INR',
            'status' => true,
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/service-packages')
            ->assertOk()
            ->assertJsonPath('data.0.price_label', 'Starting ₹4,99,999')
            ->assertJsonPath('data.0.price_amount', '499999.00');
    }
}
