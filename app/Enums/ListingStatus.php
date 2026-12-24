<?php

namespace App\Enums;

enum ListingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case Rented = 'rented';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for approval',
            self::Approved => 'Live',
            self::Rejected => 'Not approved',
            self::Sold => 'Sold',
            self::Rented => 'Rented',
        };
    }

    /**
     * Whether the listing has been closed after a sale or rental.
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::Sold, self::Rented], true);
    }
}
