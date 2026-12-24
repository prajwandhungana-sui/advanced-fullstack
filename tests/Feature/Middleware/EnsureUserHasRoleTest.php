<?php

namespace Tests\Feature\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureUserHasRoleTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('otherRoles')]
    public function test_forbids_opening_another_roles_dashboard_by_url(UserRole $role, string $route): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route($route))->assertForbidden();
    }

    /**
     * @return array<string, array{UserRole, string}>
     */
    public static function otherRoles(): array
    {
        return [
            'buyer opens seller' => [UserRole::Buyer, 'seller.dashboard'],
            'buyer opens admin' => [UserRole::Buyer, 'admin.dashboard'],
            'seller opens buyer' => [UserRole::Seller, 'buyer.dashboard'],
            'seller opens admin' => [UserRole::Seller, 'admin.dashboard'],
            'admin opens buyer' => [UserRole::Admin, 'buyer.dashboard'],
            'admin opens seller' => [UserRole::Admin, 'seller.dashboard'],
        ];
    }
}
