<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_address_shows_the_404_page_to_a_visitor(): void
    {
        $response = $this->get('/no-such-page');

        $response->assertNotFound()
            ->assertSee('We could not find this page')
            ->assertSee('Log in');
    }

    public function test_404_page_keeps_the_menu_of_the_signed_in_user(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/no-such-page');

        $response->assertNotFound()->assertSee('Log out')->assertDontSee('Sign up');
    }

    public function test_403_page_names_the_account_and_leads_to_its_dashboard(): void
    {
        $buyer = User::factory()->create(['name' => 'Asha Rai']);

        $response = $this->actingAs($buyer)->get(route('admin.dashboard'));

        $response->assertForbidden()
            ->assertSee('You are logged in as Asha Rai, with a buyer account.')
            ->assertSee(route('dashboard'));
    }

    public function test_500_page_opens_without_the_database_and_hides_the_cause(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/broken', fn () => throw new RuntimeException('secret detail'));
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });
        Auth::shouldReceive('user')->never();

        $response = $this->get('/broken');

        $response->assertInternalServerError()
            ->assertSee('Something went wrong')
            ->assertSee(route('home'))
            ->assertDontSee('secret detail');
        $this->assertSame(0, $queries);
    }

    #[TestWith([413, 'Your photos are too large'])]
    #[TestWith([419, 'This page was open too long'])]
    #[TestWith([429, 'Too many tries'])]
    #[TestWith([418, 'This did not work'])]
    public function test_other_errors_explain_what_to_do(int $status, string $title): void
    {
        Route::middleware('web')->get('/broken', fn () => abort($status));

        $this->get('/broken')->assertStatus($status)->assertSee($title)->assertSee('Go back');
    }

    public function test_script_gets_an_error_as_json(): void
    {
        $this->getJson('/no-such-page')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
