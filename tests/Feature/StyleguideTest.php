<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StyleguideTest extends TestCase
{
    use RefreshDatabase;

    public function test_opens_on_a_local_computer(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $response = $this->get(route('styleguide'));

        $response->assertOk()->assertSee('Styleguide')->assertSee('Rs 12,50,000');
    }

    public function test_is_missing_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get(route('styleguide'))->assertNotFound();
    }
}
