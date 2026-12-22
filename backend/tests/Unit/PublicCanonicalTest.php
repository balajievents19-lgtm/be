<?php

namespace Tests\Unit;

use App\Support\PublicCanonical;
use PHPUnit\Framework\TestCase;

class PublicCanonicalTest extends TestCase
{
    public function test_it_rewrites_offsite_and_mismatched_blog_canonicals(): void
    {
        $site = 'https://www.balajiroyalevents.com';

        $this->assertSame(
            $site.'/blog/live-slug',
            PublicCanonical::official('https://balajieventjjn.com/blog/old-slug', '/blog/live-slug', $site)
        );

        $this->assertSame(
            $site.'/blog/live-slug',
            PublicCanonical::official('https://www.balajiroyalevents.com/blog/old-slug', '/blog/live-slug', $site)
        );

        $this->assertSame(
            $site.'/blog/live-slug',
            PublicCanonical::official('https://www.balajiroyalevents.com/blog/live-slug', '/blog/live-slug', $site)
        );

        $this->assertSame(
            $site,
            PublicCanonical::official('/', '/', $site)
        );
    }
}
