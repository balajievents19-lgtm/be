<?php

namespace Tests\Unit;

use App\Support\Seo\SeoAnalyzer;
use PHPUnit\Framework\TestCase;

class SeoAnalyzerTest extends TestCase
{
    public function test_strong_page_scores_well(): void
    {
        $result = (new SeoAnalyzer)->analyze(
            'Wedding Planning in Jhunjhunu for Families',
            'Balaji Royal Events plans wedding planning in Jhunjhunu with décor, catering, and guest care for family celebrations.',
            'wedding planning in Jhunjhunu',
            str_repeat('Wedding planning in Jhunjhunu needs careful décor, catering, and guest care. ', 40),
            'wedding-planning-in-jhunjhunu',
            true,
            true,
        );

        $this->assertGreaterThanOrEqual(80, $result['score']);
        $this->assertSame('good', $result['status']);
    }

    public function test_missing_fields_need_work(): void
    {
        $result = (new SeoAnalyzer)->analyze('', '', '', '', '', true, true);

        $this->assertLessThan(50, $result['score']);
        $this->assertSame('needs_work', $result['status']);
    }
}
