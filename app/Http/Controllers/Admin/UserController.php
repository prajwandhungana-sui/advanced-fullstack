<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Show all users, or those whose name or email matches the search.
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return view('admin.users', [
            'search' => $search,
            'users' => User::with('city')
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }
}
