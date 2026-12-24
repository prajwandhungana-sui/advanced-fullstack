<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The owner, status and rejection reason are left out of the fillable attributes so that a
 * seller can never approve or reassign a listing through a form.
 */
#[Fillable([
    'category_id', 'city_id', 'title', 'description', 'price', 'type',
    'address', 'latitude', 'longitude', 'details',
])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * The listing's photos in upload order. The first one is the cover.
     *
     * @return HasMany<ListingImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('id');
    }

    /**
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * The users who saved this listing.
     *
     * @return BelongsToMany<User, $this>
     */
    public function favouritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourites')->withTimestamps();
    }

    /**
     * Listings that are open to buyers now.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved)->fromActiveSeller();
    }

    /**
     * Listings with a public page: approved ones, and those since sold or rented.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->whereIn('status', [ListingStatus::Approved, ListingStatus::Sold, ListingStatus::Rented])->fromActiveSeller();
    }

    /**
     * Listings waiting for an admin.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function awaitingReview(Builder $query): void
    {
        $query->where('status', ListingStatus::Pending)->fromActiveSeller();
    }

    /**
     * Leave out listings whose seller is suspended.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function fromActiveSeller(Builder $query): void
    {
        $query->whereHas('seller', fn (Builder $seller) => $seller->whereNull('suspended_at'));
    }

    /**
     * Put the nearest listings first. Listings without coordinates count
     * from the centre of their city.
     *
     * This treats the ground as flat, which is accurate enough inside Nepal.
     * A degree of longitude is shorter than a degree of latitude, and the
     * cosine corrects that. The order is the same with or without the square
     * root, so it is left out.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function nearestTo(Builder $query, float $latitude, float $longitude): void
    {
        $north = 'coalesce(listings.latitude, (select cities.latitude from cities where cities.id = listings.city_id)) - ?';
        $east = '(coalesce(listings.longitude, (select cities.longitude from cities where cities.id = listings.city_id)) - ?) * ?';
        $shrink = cos(deg2rad($latitude));

        $query->orderByRaw(
            "({$north}) * ({$north}) + ({$east}) * ({$east})",
            [$latitude, $latitude, $longitude, $shrink, $longitude, $shrink],
        );
    }

    /**
     * How far away this listing is, or its city centre if the exact place is
     * not known.
     */
    public function distanceInKm(float $latitude, float $longitude): float
    {
        return City::kmBetween(
            $this->latitude ?? $this->city->latitude,
            $this->longitude ?? $this->city->longitude,
            $latitude,
            $longitude,
        );
    }

    /**
     * The same rule as the visibleToPublic scope, for one loaded listing.
     */
    public function isVisibleToPublic(): bool
    {
        return ($this->status === ListingStatus::Approved || $this->status->isClosed())
            && ! $this->seller->isSuspended();
    }

    /**
     * An amount with South Asian digit grouping, such as "Rs 12,50,000".
     */
    public static function formatRupees(int $amount): string
    {
        return 'Rs '.preg_replace('/(?<=\d)(?=(\d{2})*\d{3}$)/', ',', (string) $amount);
    }

    /**
     * The price ready for display.
     *
     * @return Attribute<string, never>
     */
    protected function formattedPrice(): Attribute
    {
        return Attribute::get(function (): string {
            $price = self::formatRupees($this->price);

            return $this->type === ListingType::Rent ? $price.' per month' : $price;
        });
    }

    /**
     * The category details ready for display, as label and value pairs.
     *
     * @return array<string, string>
     */
    public function detailRows(): array
    {
        $rows = [];

        foreach ($this->category->detailFields() as $key => $field) {
            $value = $this->details[$key] ?? null;

            if ($value !== null) {
                $rows[$field['label']] = (string) ($field['options'][$value] ?? $value);
            }
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'type' => ListingType::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'details' => 'array',
            'status' => ListingStatus::class,
        ];
    }
}
