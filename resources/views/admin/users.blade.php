<x-layouts.app title="Users">
    <h1>Users</h1>

    <form method="GET" action="{{ route('admin.users.index') }}" class="search-line" role="search">
        <x-field name="q" label="Search by name or email" type="search" maxlength="100" :value="$search" />
        <x-button>Search</x-button>
    </form>

    @if ($users->isEmpty())
        <x-empty-state title="No users found">
            <p>No users match {{ $search }}.</p>
            <a href="{{ route('admin.users.index') }}" class="text-link">Show all users</a>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($users as $user)
                <li class="row">
                    <div class="row__main">
                        <h2 class="row__title">{{ $user->name }}</h2>
                        <p>{{ ucfirst($user->role->value) }}@if ($user->isSuspended()), <strong>suspended</strong>@endif</p>
                        <p class="soft small">{{ $user->email }}, {{ $user->city?->name ?? 'No city' }}</p>
                    </div>
                    @can('suspend', $user)
                        <form
                            method="POST"
                            action="{{ route($user->isSuspended() ? 'admin.suspended-users.destroy' : 'admin.suspended-users.store', $user) }}"
                            @if (! $user->isSuspended()) data-confirm="Suspend {{ $user->name }}? They cannot log in, and their listings are hidden." data-confirm-yes="Suspend" @endif
                        >
                            @csrf
                            @if ($user->isSuspended())
                                @method('DELETE')
                                <x-button variant="outline">Restore<span class="sr-only"> {{ $user->name }}</span></x-button>
                            @else
                                <x-button variant="danger">Suspend<span class="sr-only"> {{ $user->name }}</span></x-button>
                            @endif
                        </form>
                    @elseif ($user->is(auth()->user()))
                        <span class="soft small">Your account</span>
                    @endcan
                </li>
            @endforeach
        </ul>

        {{ $users->links() }}
    @endif
</x-layouts.app>
