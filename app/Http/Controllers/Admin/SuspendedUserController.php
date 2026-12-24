<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SuspendedUserController extends Controller
{
    /**
     * Suspend a user. They are logged out, and their listings are hidden.
     */
    public function store(User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->suspended_at ??= now();
        $user->save();

        return back()->with('status', "{$user->name} was suspended.");
    }

    /**
     * Restore a suspended user, which also shows their listings again.
     */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->suspended_at = null;
        $user->save();

        return back()->with('status', "{$user->name} was restored.");
    }
}
