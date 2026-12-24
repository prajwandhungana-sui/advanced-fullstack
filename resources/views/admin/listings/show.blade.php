<x-layouts.app :title="'Review: '.$listing->title">
    <a href="{{ route('admin.listings.index') }}" class="text-link self-start">Back to pending</a>

    <div class="detail">
        <x-gallery :listing="$listing" />

        <div class="detail__side">
            <x-listing-heading :listing="$listing" />
            <x-facts :rows="$listing->detailRows()" />
            {{-- The seller's browser makes this copy, so an admin has to see it too. --}}
            <div class="stack">
                <p class="font-semibold">Photo on the listing card</p>
                <div class="row__photo"><x-listing-photo :listing="$listing" eager /></div>
            </div>
            <p class="description">{{ $listing->description }}</p>
            <p class="soft small">
                Seller: {{ $listing->seller->name }}, {{ $listing->seller->approved_listings_count }} approved {{ Str::plural('listing', $listing->seller->approved_listings_count) }}
            </p>

            <section class="enquiry" aria-labelledby="review-title">
                <h2 id="review-title">Before you approve</h2>
                <ul class="list-disc pl-5">
                    <li>Photos match the title and the card photo.</li>
                    <li>The price is realistic.</li>
                    <li>No phone number in the text.</li>
                </ul>

                <form method="POST" action="{{ route('admin.listings.update', $listing) }}" class="stack" data-busy-label="Approving…">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="decision" value="approve">
                    <input type="hidden" name="version" value="{{ $listing->updated_at->toDateTimeString() }}">
                    <x-button>Approve and open next</x-button>
                </form>

                <form method="POST" action="{{ route('admin.listings.update', $listing) }}" class="stack" data-busy-label="Rejecting…">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="decision" value="reject">
                    <input type="hidden" name="version" value="{{ $listing->updated_at->toDateTimeString() }}">
                    <x-field name="reason" label="Reason, if rejecting" type="textarea" rows="3" hint="The seller sees this." maxlength="500" required />
                    <x-button variant="danger">Reject and open next</x-button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
