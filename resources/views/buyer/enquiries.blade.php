<x-layouts.app title="Sent enquiries">
    <h1>Sent enquiries</h1>

    @if ($enquiries->isEmpty())
        <x-empty-state title="No enquiries yet">
            <p>You have not sent any enquiries.</p>
            <x-button :href="route('listings.index')">Browse listings</x-button>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($enquiries as $enquiry)
                {{-- A changed listing waits for approval, so its new title, price and photo stay hidden. --}}
                @php($listing = $enquiry->listing)
                @php($isPublic = $listing->isVisibleToPublic())
                @php($name = $isPublic ? $listing->title : 'Listing not public at the moment')
                <li class="row">
                    @if ($isPublic)
                        <div class="row__photo"><x-listing-photo :listing="$listing" /></div>
                    @endif
                    <div class="row__main">
                        <h2 class="row__title">
                            @if ($isPublic)
                                <a href="{{ route('listings.show', $listing) }}" class="hover:underline">{{ $name }}</a>
                            @else
                                {{ $name }}
                            @endif
                        </h2>
                        @if ($isPublic)
                            <p>{{ $listing->formatted_price }}</p>
                        @else
                            <p class="description">You wrote: {{ $enquiry->message }}</p>
                        @endif
                        <p class="soft small">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                        <p class="my-1"><x-status-badge :status="$enquiry->status" /></p>
                        @if ($phone = $enquiry->sellerPhone())
                            <p>{{ $listing->seller->name }}, <strong>{{ $phone }}</strong></p>
                        @elseif ($enquiry->status === App\Enums\EnquiryStatus::Declined)
                            <p class="soft small">The seller declined this enquiry</p>
                        @else
                            <p class="soft small">Sent {{ $enquiry->created_at->diffForHumans() }}</p>
                        @endif
                    </div>
                    @if ($phone)
                        <x-button :href="'tel:+977'.$phone">Call seller<span class="sr-only"> about {{ $name }}</span></x-button>
                    @elseif ($enquiry->status === App\Enums\EnquiryStatus::Pending)
                        <form method="POST" action="{{ route('buyer.enquiries.destroy', $enquiry) }}" data-confirm="Cancel this enquiry?" data-confirm-yes="Cancel enquiry">
                            @csrf
                            @method('DELETE')
                            <x-button variant="outline">Cancel<span class="sr-only"> enquiry about {{ $name }}</span></x-button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $enquiries->links() }}
    @endif
</x-layouts.app>
