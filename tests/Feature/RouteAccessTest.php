<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Routes;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Checks every route the application has, so that a route added later without
 * a login or role rule makes a test fail.
 */
class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The only pages a visitor may open.
     */
    private const array PUBLIC_ROUTES = [
        'home', 'styleguide', 'listings.index', 'listings.show',
        'register', 'register.store', 'login', 'login.store',
    ];

    public function test_visitors_are_sent_to_log_in_from_every_other_route(): void
    {
        $routes = $this->siteRoutes()->reject(fn (Route $route): bool => in_array($route->getName(), self::PUBLIC_ROUTES, true));

        $this->assertGreaterThan(25, $routes->count());

        foreach ($routes as $route) {
            $response = $this->call($route->methods()[0], $this->address($route));

            $this->assertTrue($response->isRedirect(route('login')), "{$route->getName()} opened for a visitor.");
        }
    }

    #[DataProvider('roles')]
    public function test_role_pages_are_closed_to_the_other_roles(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $routes = $this->siteRoutes()->filter(function (Route $route) use ($role): bool {
            $area = strtok($route->getName(), '.');

            return $area !== $role->value && UserRole::tryFrom($area) !== null;
        });

        $this->assertGreaterThan(10, $routes->count());

        foreach ($routes as $route) {
            // The records do not exist. A 403 instead of a 404 shows that the
            // role is checked first and nothing is revealed about them.
            $status = $this->call($route->methods()[0], $this->address($route))->getStatusCode();

            $this->assertSame(403, $status, "{$route->getName()} answered a {$role->value} with {$status}.");
        }
    }

    public function test_private_files_have_no_address(): void
    {
        $this->assertFalse(Routes::has('storage.local'));
        $this->assertFalse(Routes::has('storage.local.upload'));
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function roles(): array
    {
        return [
            'buyer' => [UserRole::Buyer],
            'seller' => [UserRole::Seller],
            'admin' => [UserRole::Admin],
        ];
    }

    /**
     * The routes from routes/web.php that have a name.
     *
     * @return Collection<int, Route>
     */
    private function siteRoutes(): Collection
    {
        return collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => $route->getName() !== null && in_array('web', $route->gatherMiddleware(), true))
            ->values();
    }

    private function address(Route $route): string
    {
        return '/'.preg_replace('/\{\w+\??\}/', '999', $route->uri());
    }
}
