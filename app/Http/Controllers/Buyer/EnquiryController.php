<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\EnquiryStatus;
use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\EnquiryRequest;
use App\Models\Enquiry;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    /**
     * Show the enquiries this buyer has sent.
     */
    public function index(Request $request): View
    {
        return view('buyer.enquiries', [
            'enquiries' => $request->user()->enquiries()
                ->with(['listing.category', 'listing.city', 'listing.images', 'listing.seller'])
                ->latest('id')
                ->paginate(10),
        ]);
    }

    /**
     * Send an enquiry. The listing's row is locked first, so that two taps
     * at the same moment cannot create two enquiries.
     */
    public function store(EnquiryRequest $request, Listing $listing): RedirectResponse
    {
        $problem = DB::transaction(function () use ($request, $listing): ?string {
            $listing = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            if ($listing->status !== ListingStatus::Approved) {
                return 'This listing no longer takes enquiries.';
            }

            $latest = $request->user()->enquiries()->whereBelongsTo($listing)->latest('id')->first();

            if ($latest?->status->isActive()) {
                return 'You have already sent an enquiry about this listing.';
            }

            $enquiry = $listing->enquiries()->make($request->validated());
            $enquiry->buyer()->associate($request->user());
            $enquiry->status = EnquiryStatus::Pending;
            $enquiry->save();

            return null;
        });

        return redirect()->to(route('listings.show', $listing).'#enquiry')->with($problem === null
            ? ['status' => "Enquiry sent. The seller's reply will appear here."]
            : ['error' => $problem]);
    }

    /**
     * Cancel an enquiry the seller has not answered yet. It is kept, with
     * the status "cancelled", so both people can still see what happened.
     */
    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('cancel', $enquiry);

        if (! $enquiry->changeStatusFromPending(EnquiryStatus::Cancelled)) {
            return back()->with('error', "This enquiry was already {$enquiry->status->value}.");
        }

        return back()->with('status', 'Enquiry cancelled.');
    }
}
