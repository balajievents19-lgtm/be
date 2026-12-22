<?php

namespace Tests\Unit;

use App\Support\Brand;
use PHPUnit\Framework\TestCase;

class BrandTest extends TestCase
{
    public function test_name_normalizes_outdated_labels(): void
    {
        $this->assertSame('Balaji Royal Events', Brand::name(null));
        $this->assertSame('Balaji Royal Events', Brand::name(''));
        $this->assertSame('Balaji Royal Events', Brand::name('Balaji Events'));
        $this->assertSame('Balaji Royal Events', Brand::name('Balaji Event'));
        $this->assertSame('Balaji Royal Events', Brand::name('BALAJI EVENTS'));
        $this->assertSame('Balaji Royal Events', Brand::name('BalajiEvent'));
        $this->assertSame('Balaji Royal Events', Brand::name('BalajiEvents'));
        $this->assertSame(
            'Contact Balaji Royal Events in Jhunjhunu',
            Brand::name('Contact Balaji Events in Jhunjhunu')
        );
    }

    public function test_rewrite_leaves_empty_optional_text_empty(): void
    {
        $this->assertNull(Brand::rewrite(null));
        $this->assertSame('', Brand::rewrite(''));
        $this->assertSame('Wedding planning in Rajasthan', Brand::rewrite('Wedding planning in Rajasthan'));
        $this->assertSame(
            'Trusted across Jhunjhunu, Mandawa and Alsisar',
            Brand::rewrite('Trusted across Jhunjhunu, Jaipur and Udaipur')
        );
        $this->assertSame(
            'weddings across Jhunjhunu, Mandawa, Alsisar, Khetri and nearby destinations',
            Brand::rewrite('weddings across Jhunjhunu, Mandawa, Alsisar, Jaipur and nearby destinations')
        );
        $this->assertSame(
            'Jhunjhunu, Mandawa, Alsisar, Khetri and nearby areas',
            Brand::rewrite('Jhunjhunu, Mandawa, Alsisar, Jaipur and nearby areas')
        );
        $this->assertSame(
            'serving Mandawa, Alsisar and nearby destinations',
            Brand::rewrite('serving Jaipur, Mandawa, Alsisar and nearby destinations')
        );
        $this->assertSame(
            'Jhunjhunu • Mandawa • Alsisar',
            Brand::rewrite('Udaipur • Jaipur • Shekhawati')
        );
        $this->assertSame(
            'Plan Royal Wedding Rajasthan, Destination Wedding Rajasthan',
            Brand::rewrite('Plan Royal Wedding Jaipur, Destination Wedding Udaipur')
        );
    }
}
