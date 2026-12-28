<?php

namespace Tests\Unit;

use App\Support\Seo\IndexCoverage;
use PHPUnit\Framework\TestCase;

class IndexCoverageTest extends TestCase
{
    public function test_every_non_indexed_group_has_an_official_next_step(): void
    {
        $coverage = new IndexCoverage;
        $findings = $coverage->findings();

        $this->assertNotEmpty($findings);
        $this->assertSame(45, IndexCoverage::INDEXED_PAGES);
        $this->assertSame(24, IndexCoverage::NOT_INDEXED_PAGES);

        foreach ($findings as $finding) {
            $this->assertNotSame('', trim($finding['solution']));
            $this->assertContains($finding['action'], ['inspect', 'none', 'fixed']);
            if ($finding['action'] === 'inspect') {
                $this->assertStringContainsString('search.google.com/search-console/inspect', $coverage->inspectUrl($finding['url']));
                $this->assertStringContainsString(rawurlencode($finding['url']), $coverage->inspectUrl($finding['url']));
            }
        }
    }
}
