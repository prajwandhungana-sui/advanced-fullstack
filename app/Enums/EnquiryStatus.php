<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for the seller',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Whether the enquiry stops the buyer from sending another one.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Accepted], true);
    }
}
