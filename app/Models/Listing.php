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
 * The owner and status are left out of the fillable attributes so that a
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
     * Only listings that the public may see.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved);
    }

    /**
     * The price with South Asian digit grouping, such as "Rs 12,50,000".
     *
     * @return Attribute<string, never>
     */
    protected function formattedPrice(): Attribute
    {
        return Attribute::get(function (): string {
            $price = 'Rs '.preg_replace('/(?<=\d)(?=(\d{2})*\d{3}$)/', ',', (string) $this->price);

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
