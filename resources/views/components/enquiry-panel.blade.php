@props(['listing', 'enquiry' => null])

@php
    $isAccepted = $enquiry?->status === App\Enums\EnquiryStatus::Accepted;
    $isWaiting = $enquiry?->status === App\Enums\EnquiryStatus::Pending;
    $phone = $enquiry?->sellerPhone();
@endphp

<section
    id="enquiry"
    {{ $attributes->merge(['class' => 'enquiry']) }}
    aria-labelledby="enquiry-title"
    @if ($isAccepted) data-reveal-once="enquiry-{{ $enquiry->id }}" @endif
>
    <h2 id="enquiry-title">
        @if ($isAccepted)
            Your enquiry was accepted
        @elseif ($isWaiting)
            Your enquiry
        @elseif ($listing->status->isClosed())
            {{ $listing->status->label() }}
        @else
            Send an enquiry
        @endif
    </h2>

    @if ($enquiry && ($enquiry->status->isActive() || ! $listing->status->isClosed()))
        <x-status-badge :status="$enquiry->status" />
    @endif

    @if ($listing->category->slug === 'land')
        <p class="notice notice--warning">
            <strong class="block">Check the ownership documents yourself.</strong>
            We do not check land ownership. See the documents before you pay anything.
        </p>
    @endif

    @if ($isAccepted)
        @if ($phone)
            <p>{{ $listing->seller->name }} will take your call.</p>
            <p class="phone">{{ $phone }}</p>
            <x-button :href="'tel:+977'.$phone">Call seller</x-button>
        @endif
        <p class="soft small">Sent {{ $enquiry->created_at->format('j F') }}, accepted {{ $enquiry->updated_at->format('j F') }}</p>
    @elseif ($isWaiting)
        <p class="description">{{ $enquiry->message }}</p>
        <p class="soft small">Sent {{ $enquiry->created_at->format('j F') }}. You see the seller's phone number if they accept.</p>
        <form method="POST" action="{{ route('buyer.enquiries.destroy', $enquiry) }}" data-confirm="Cancel this enquiry?" data-confirm-yes="Cancel enquiry">
            @csrf
            @method('DELETE')
            <x-button variant="outline">Cancel enquiry</x-button>
        </form>
    @elseif ($listing->status->isClosed())
        <p>This listing no longer takes enquiries.</p>
    @elseif (auth()->guest())
        <p>Log in to write to the seller. You will come back to this listing.</p>
        <x-button :href="route('login', ['listing' => $listing->id])">Log in to send an enquiry</x-button>
    @else
        @if ($enquiry?->status === App\Enums\EnquiryStatus::Declined)
            <p>The seller declined your last enquiry. You can write again.</p>
        @endif
        <form method="POST" action="{{ route('buyer.enquiries.store', $listing) }}" class="stack" data-busy-label="Sending…">
            @csrf
            <x-field name="message" label="Your message" type="textarea" rows="4" maxlength="1000" placeholder="Is this still available? I can visit on Saturday." required />
            <x-button>Send enquiry</x-button>
        </form>
        <p class="soft small">The seller sees your name and message. You see their phone number if they accept.</p>
    @endif
</section>
