<?php

namespace Tests\Unit;

use App\Support\PackagePrice;
use App\Support\PublicNap;
use PHPUnit\Framework\TestCase;

class PublicNapTest extends TestCase
{
    public function test_conflicting_street_addresses_fall_back_to_city(): void
    {
        $this->assertSame(
            PublicNap::CITY_LOCATION,
            PublicNap::publicAddress(
                'Golai Mod, Road No.3, Near JM Bajaj Bike Agency, Jhunjhunu, ( Rajasthan )',
                'Ward No.22, Near Jm Bajaj Bike Agency'
            )
        );
        $this->assertNull(
            PublicNap::streetAddressForSchema(
                'Golai Mod, Road No.3, Near JM Bajaj Bike Agency, Jhunjhunu, ( Rajasthan )',
                'Ward No.22, Near Jm Bajaj Bike Agency'
            )
        );
    }

    public function test_matching_addresses_remain_public(): void
    {
        $address = 'Jhunjhunu, Rajasthan, India';
        $this->assertSame($address, PublicNap::publicAddress($address, $address));
    }

    public function test_package_price_requires_matching_label_and_amount(): void
    {
        $this->assertFalse(PackagePrice::isConsistent('Starting ₹13,99,999', '499999.00'));
        $this->assertFalse(PackagePrice::isConsistent('Starting ₹10,49,999', null));
        $this->assertTrue(PackagePrice::isConsistent('Starting ₹4,99,999', '499999.00'));
        $this->assertSame('Enquire for Pricing', PackagePrice::publicLabel('Starting ₹13,99,999', '499999.00'));
        $this->assertSame('Starting ₹4,99,999', PackagePrice::publicLabel('Starting ₹4,99,999', '499999.00'));
    }
}
