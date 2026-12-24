<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    use ReturnsToListing;

    /**
     * Show the signup form.
     */
    public function create(Request $request): View
    {
        return view('auth.register', [
            'listing' => $this->rememberListing($request),
            'cities' => City::orderBy('name')->get(),
        ]);
    }

    /**
     * Create a buyer or seller account and sign the new user in.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'city_id', 'password']));
        $user->role = $request->enum('role', UserRole::class);
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('dashboard'))
            ->with('status', "Welcome, {$user->name}. Your account is ready.");
    }
}
