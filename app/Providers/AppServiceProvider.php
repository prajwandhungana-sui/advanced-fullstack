<?php

namespace App\Providers;

use App\Enums\EnquiryStatus;
use App\Enums\UserRole;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        View::composer('components.layouts.app', fn (ViewContract $view) => $view->with([
            'accountCity' => Auth::user()?->city?->slug,
            'navigation' => $this->navigation(Auth::user()),
            'postUrl' => $this->postUrl(Auth::user()),
        ]));

        RateLimiter::for('login', function (Request $request) {
            $email = is_string($request->input('email')) ? $request->input('email') : '';

            $tooManyAttempts = fn (Request $request, array $headers) => redirect()
                ->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $headers['Retry-After']])]);

            // The first limit protects one account. The second stops someone
            // from trying one common password on many accounts.
            return [
                Limit::perMinute(5)->by(Str::transliterate(Str::lower($email).'|'.$request->ip()))->response($tooManyAttempts),
                Limit::perMinute(30)->by('login|'.$request->ip())->response($tooManyAttempts),
            ];
        });
    }

    /**
     * The main menu for a role, as route name and label pairs.
     *
     * @return array<string, string>
     */
    private function navigation(?User $user): array
    {
        return match ($user?->role) {
            null => [
                'listings.index' => 'Browse',
                'login' => 'Log in',
                'register' => 'Sign up',
            ],
            UserRole::Buyer => [
                'listings.index' => 'Browse',
                'buyer.favourites.index' => 'Saved',
                'buyer.enquiries.index' => 'Enquiries',
                'buyer.dashboard' => 'Dashboard',
            ],
            UserRole::Seller => [
                'seller.dashboard' => 'Dashboard',
                'seller.listings.index' => 'My listings',
                'seller.enquiries.index' => $this->withCount('Enquiries', Enquiry::where('status', EnquiryStatus::Pending)
                    ->whereHas('listing', fn ($query) => $query->whereBelongsTo($user, 'seller'))
                    ->count()),
            ],
            UserRole::Admin => [
                'admin.dashboard' => 'Dashboard',
                'admin.listings.index' => $this->withCount('Pending', Listing::awaitingReview()->count()),
                'admin.categories.index' => 'Categories',
                'admin.users.index' => 'Users',
            ],
        };
    }

    /**
     * Where "Post a listing" leads: the form for sellers, signing up as a
     * seller for visitors, and nowhere for buyers and admins.
     */
    private function postUrl(?User $user): ?string
    {
        return match ($user?->role) {
            null => route('register', ['role' => UserRole::Seller->value]),
            UserRole::Seller => route('seller.listings.create'),
            default => null,
        };
    }

    private function withCount(string $label, int $count): string
    {
        return $count > 0 ? "{$label} ({$count})" : $label;
    }
}
