<?php

namespace App\Http\Controllers\Seller;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\EnquiryReplyRequest;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    /**
     * Show the enquiries about the seller's listings, unanswered ones first.
     */
    public function index(Request $request): View
    {
        return view('seller.enquiries', [
            'enquiries' => Enquiry::whereHas('listing', fn ($query) => $query->whereBelongsTo($request->user(), 'seller'))
                ->with(['buyer', 'listing'])
                ->orderByRaw('status = ? desc', [EnquiryStatus::Pending->value])
                ->latest('id')
                ->paginate(10),
        ]);
    }

    /**
     * Accept or decline an enquiry. Accepting shares the seller's phone number.
     */
    public function update(EnquiryReplyRequest $request, Enquiry $enquiry): RedirectResponse
    {
        $status = $request->enum('status', EnquiryStatus::class);
        $buyerName = $enquiry->buyer->name;

        if (! $enquiry->changeStatusFromPending($status)) {
            return back()->with('error', $enquiry->status === EnquiryStatus::Cancelled
                ? "{$buyerName} cancelled this enquiry."
                : 'You have already answered this enquiry.');
        }

        return back()->with('status', $status === EnquiryStatus::Accepted
            ? "Accepted. {$buyerName} can now see your phone number."
            : "Declined. {$buyerName} cannot see your phone number.");
    }
}
