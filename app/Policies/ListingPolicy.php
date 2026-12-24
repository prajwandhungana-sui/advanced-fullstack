<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Enums\UserRole;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ListingPolicy
{
    /**
     * Anyone may see an approved listing. Others are visible only to their
     * seller and to admins, and look missing to everyone else.
     */
    public function view(?User $user, Listing $listing): Response
    {
        $isVisible = $listing->status === ListingStatus::Approved
            || $user?->role === UserRole::Admin
            || ($user !== null && $this->owns($user, $listing));

        return $isVisible ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Sellers may edit their own listings until they are sold or rented.
     */
    public function update(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing) && ! $listing->status->isClosed();
    }

    /**
     * Sellers may delete their own listings.
     */
    public function delete(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing);
    }

    private function owns(User $user, Listing $listing): bool
    {
        return $user->role === UserRole::Seller && $listing->user_id === $user->id;
    }
}
