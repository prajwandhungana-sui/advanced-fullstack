<?php

namespace App\Models;

use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'latitude', 'longitude'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    /**
     * The name used in the page's data-city attribute and in local storage.
     *
     * @return Attribute<string, never>
     */
    protected function slug(): Attribute
    {
        return Attribute::get(fn (): string => Str::slug($this->name));
    }

    /**
     * How far a place is from the city centre.
     */
    public function distanceInKm(float $latitude, float $longitude): float
    {
        return self::kmBetween($this->latitude, $this->longitude, $latitude, $longitude);
    }

    /**
     * The distance between two places, treating the ground as flat. One
     * degree of latitude is about 111 km.
     */
    public static function kmBetween(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $north = $toLatitude - $fromLatitude;
        $east = ($toLongitude - $fromLongitude) * cos(deg2rad($toLatitude));

        return 111.32 * sqrt($north ** 2 + $east ** 2);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
