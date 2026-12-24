<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_see_the_users(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_search_matches_name_or_email(): void
    {
        User::factory()->create(['name' => 'Sita Rai', 'email' => 'first@example.com']);
        User::factory()->create(['name' => 'Anita Gurung', 'email' => 'sita@example.com']);
        User::factory()->create(['name' => 'Bikash Thapa', 'email' => 'bikash@example.com']);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index', ['q' => 'sita']));

        $response->assertOk()->assertSee('Sita Rai')->assertSee('Anita Gurung')->assertDontSee('Bikash Thapa');
    }

    public function test_search_without_a_match_says_so(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index', ['q' => 'nobody']));

        $response->assertOk()->assertSee('No users match nobody.');
    }
}
