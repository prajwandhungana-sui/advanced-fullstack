<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EnquiryPolicy
{
    /**
     * Buyers may cancel the enquiries they sent.
     */
    public function cancel(User $user, Enquiry $enquiry): Response
    {
        return $enquiry->buyer_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Sellers may answer enquiries about their own listings.
     */
    public function reply(User $user, Enquiry $enquiry): Response
    {
        return $enquiry->listing->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
