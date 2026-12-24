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
                @php($listing = $enquiry->listing)
                <li class="row">
                    <div class="row__photo"><x-listing-photo :listing="$listing" /></div>
                    <div class="row__main">
                        <h2 class="row__title">
                            @if ($listing->isVisibleToPublic())
                                <a href="{{ route('listings.show', $listing) }}" class="hover:underline">{{ $listing->title }}</a>
                            @else
                                {{ $listing->title }}
                            @endif
                        </h2>
                        <p>{{ $listing->formatted_price }}</p>
                        <p class="soft small">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                        <p class="my-1"><x-status-badge :status="$enquiry->status" /></p>
                        @if ($phone = $enquiry->sellerPhone())
                            <p>{{ $listing->seller->name }}, <strong>{{ $phone }}</strong></p>
                        @elseif ($enquiry->status === App\Enums\EnquiryStatus::Declined)
                            <p class="soft small">The seller declined this enquiry</p>
                        @else
                            <p class="soft small">Sent {{ $enquiry->created_at->diffForHumans() }}</p>
                        @endif
                        @if (! $listing->isVisibleToPublic())
                            <p class="soft small">This listing is not public at the moment</p>
                        @endif
                    </div>
                    @if ($phone)
                        <x-button :href="'tel:+977'.$phone">Call seller<span class="sr-only"> about {{ $listing->title }}</span></x-button>
                    @elseif ($enquiry->status === App\Enums\EnquiryStatus::Pending)
                        <form method="POST" action="{{ route('buyer.enquiries.destroy', $enquiry) }}" data-confirm="Cancel this enquiry?" data-confirm-yes="Cancel enquiry">
                            @csrf
                            @method('DELETE')
                            <x-button variant="outline">Cancel<span class="sr-only"> enquiry about {{ $listing->title }}</span></x-button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $enquiries->links() }}
    @endif
</x-layouts.app>
