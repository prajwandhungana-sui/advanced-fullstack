<?php

namespace App\Enums;

enum ListingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case Rented = 'rented';
}
