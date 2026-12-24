<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['message'])]
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Answer or cancel a waiting enquiry. The status is checked by the same
     * query that changes it, so the buyer and seller cannot both succeed.
     */
    public function changeStatusFromPending(EnquiryStatus $status): bool
    {
        $wasPending = static::whereKey($this->getKey())
            ->where('status', EnquiryStatus::Pending)
            ->update(['status' => $status]) === 1;

        $this->refresh();

        return $wasPending;
    }

    /**
     * The seller's number, only once they have accepted. Pages must use this
     * instead of reading the phone from the seller.
     */
    public function sellerPhone(): ?string
    {
        $seller = $this->listing->seller;

        return $this->status === EnquiryStatus::Accepted && ! $seller->isSuspended()
            ? $seller->phone
            : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
        ];
    }
}
