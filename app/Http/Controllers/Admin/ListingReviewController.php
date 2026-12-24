<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingReviewRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ListingReviewController extends Controller
{
    /**
     * Show the listings waiting for approval, oldest first.
     */
    public function index(): View
    {
        return view('admin.listings.index', [
            'listings' => Listing::awaitingReview()
                ->with(['category', 'city', 'images'])
                ->oldest('updated_at')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    /**
     * Show one waiting listing with the approve and reject forms.
     */
    public function show(Listing $listing): View|RedirectResponse
    {
        if ($listing->status !== ListingStatus::Pending) {
            return redirect()->route('admin.listings.index')->with('error', 'That listing was already reviewed.');
        }

        return view('admin.listings.show', [
            'listing' => $listing->load(['category', 'city', 'images', 'seller' => fn ($query) => $query->withCount([
                'listings as approved_listings_count' => fn ($query) => $query->where('status', ListingStatus::Approved),
            ])]),
        ]);
    }

    /**
     * Approve or reject a listing, then open the next one. The query only
     * matches the exact version the admin was looking at.
     */
    public function update(ListingReviewRequest $request, Listing $listing): RedirectResponse
    {
        $isApproved = $request->validated('decision') === 'approve';

        $wasReviewed = Listing::whereKey($listing->id)
            ->where('status', ListingStatus::Pending)
            ->where('updated_at', $request->validated('version'))
            ->update([
                'status' => $isApproved ? ListingStatus::Approved : ListingStatus::Rejected,
                'rejection_reason' => $isApproved ? null : $request->validated('reason'),
            ]) === 1;

        if (! $wasReviewed && $listing->refresh()->status === ListingStatus::Pending) {
            return redirect()
                ->route('admin.listings.show', $listing)
                ->with('error', 'This listing has changed. Check it again.');
        }

        $message = match (true) {
            ! $wasReviewed => 'Already reviewed.',
            $isApproved => 'Approved.',
            default => 'Rejected.',
        };
        $next = Listing::awaitingReview()->oldest('updated_at')->orderBy('id')->first();

        return $next === null
            ? redirect()->route('admin.listings.index')->with('status', $message)
            : redirect()->route('admin.listings.show', $next)->with('status', "{$message} Next: {$next->title}");
    }
}
