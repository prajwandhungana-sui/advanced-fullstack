<x-layouts.app title="Received enquiries">
    <h1>Received enquiries</h1>

    @if ($enquiries->isEmpty())
        <x-empty-state title="No enquiries yet">
            <p>They appear here when a buyer writes to you.</p>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($enquiries as $enquiry)
                @php($isNew = $enquiry->status === App\Enums\EnquiryStatus::Pending)
                <li class="row">
                    <div class="row__main">
                        <h2 class="row__title">
                            {{ $enquiry->buyer->name }}
                            @if ($isNew)
                                <span class="tag">New</span>
                            @else
                                <x-status-badge :status="$enquiry->status" />
                            @endif
                        </h2>
                        <p class="soft small">
                            About <a href="{{ route('listings.show', $enquiry->listing) }}" class="underline">{{ $enquiry->listing->title }}</a>,
                            {{ $enquiry->created_at->diffForHumans() }}
                        </p>
                        <p class="description my-2">{{ $enquiry->message }}</p>
                        @if ($isNew)
                            <p class="soft small">If you accept, {{ $enquiry->buyer->name }} can see your phone number.</p>
                        @elseif ($enquiry->status === App\Enums\EnquiryStatus::Accepted)
                            <p class="soft small">{{ $enquiry->buyer->name }} can see your phone number.</p>
                        @endif
                    </div>
                    @if ($isNew)
                        <div class="cluster">
                            @foreach (['accepted' => 'Accept', 'declined' => 'Decline'] as $status => $label)
                                <form method="POST" action="{{ route('seller.enquiries.update', $enquiry) }}" data-busy-label="Saving…">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <x-button :variant="$status === 'accepted' && $loop->parent->first ? 'primary' : 'outline'">{{ $label }}<span class="sr-only"> {{ $enquiry->buyer->name }}</span></x-button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $enquiries->links() }}
    @endif
</x-layouts.app>
