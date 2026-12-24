<?php

namespace Tests\Feature\Middleware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AddSecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/login'])]
    #[TestWith(['/no-such-page'])]
    public function test_other_sites_cannot_show_a_page_in_a_frame(string $address): void
    {
        $response = $this->get($address);

        $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }
}
