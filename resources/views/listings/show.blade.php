@php
    $role = auth()->user()?->role;
    $isOwner = $listing->user_id === auth()->id();
    $canEnquire = $role === null || $role === App\Enums\UserRole::Buyer;
    $isAccepted = $enquiry?->status === App\Enums\EnquiryStatus::Accepted;
    $showsActionBar = $canEnquire && ! $enquiry?->status->isActive() && ! $listing->status->isClosed();
@endphp

<x-layouts.app :title="$listing->title">
    @if ($listing->status->isClosed())
        <p class="notice"><x-status-badge :status="$listing->status" /> This is no longer available.</p>
    @elseif ($listing->status !== App\Enums\ListingStatus::Approved)
        <div class="notice notice--warning stack">
            <p><x-status-badge :status="$listing->status" /> Buyers cannot see this listing.</p>
            @if ($listing->rejection_reason)
                <p>Reason: {{ $listing->rejection_reason }}</p>
            @endif
            @if ($isOwner)
                <p><a href="{{ route('seller.listings.edit', $listing) }}" class="underline font-semibold">Edit listing</a></p>
            @endif
        </div>
    @endif

    <div class="detail">
        <x-gallery :listing="$listing" />

        <div class="detail__side">
            <x-listing-heading :listing="$listing" />

            @if ($canEnquire)
                <x-favourite-button :listing="$listing" :saved="$isSaved" boxed />
            @elseif (! $isOwner && $role === App\Enums\UserRole::Seller)
                <p class="soft">Use a buyer account to save or enquire.</p>
            @endif

            @if ($isAccepted)
                <x-enquiry-panel :listing="$listing" :enquiry="$enquiry" />
            @endif

            <x-facts :rows="$listing->detailRows()" />

            <p class="description">{{ $listing->description }}</p>
            <p class="soft small">Posted by {{ $listing->seller->name }} on {{ $listing->created_at->format('j F Y') }}</p>

            @if ($showsActionBar)
                <div class="action-bar">
                    <x-button :href="$role === null ? route('login', ['listing' => $listing->id]) : '#enquiry'">Send enquiry</x-button>
                </div>
            @endif

            @if ($canEnquire && ! $isAccepted)
                <x-enquiry-panel :listing="$listing" :enquiry="$enquiry" />
            @endif
        </div>
    </div>
</x-layouts.app>
