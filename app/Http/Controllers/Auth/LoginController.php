<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    use ReturnsToListing;

    /**
     * Show the login form.
     */
    public function create(Request $request): View
    {
        return view('auth.login', ['listing' => $this->rememberListing($request)]);
    }

    /**
     * Sign the user in.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $isSuspended = false;

        // The check only runs when the password is right, so the message does
        // not tell a stranger that an account exists.
        $isSignedIn = Auth::attemptWhen($request->validated(), function (User $user) use (&$isSuspended): bool {
            return ! $isSuspended = $user->isSuspended();
        }, $request->boolean('remember'));

        if (! $isSignedIn) {
            throw ValidationException::withMessages(['email' => $isSuspended ? User::SUSPENDED_MESSAGE : __('auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign the user out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been logged out.');
    }
}
