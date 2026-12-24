<?php

namespace App\Services;

use App\Models\City;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Turns a typed address into coordinates with the OpenCage geocoding API.
 */
class AddressLookup
{
    /**
     * Answers this wide mean that OpenCage only recognised the city.
     */
    private const TOO_WIDE = ['city', 'town', 'municipality', 'county', 'state_district', 'state', 'region', 'country', 'postcode'];

    private const MAX_KM_FROM_CITY = 40;

    /**
     * Find an address in a city. Returns null when it is not found or the
     * service cannot answer, because a listing can be posted either way.
     *
     * @return array{latitude: float, longitude: float, label: string}|null
     */
    public function find(string $address, City $city): ?array
    {
        if (blank(config('services.opencage.key'))) {
            return null;
        }

        $cacheKey = 'address-lookup.'.$city->id.'.'.sha1(mb_strtolower(trim($address)));
        $answer = Cache::get($cacheKey);

        if ($answer === null) {
            $answer = $this->ask($address, $city);

            // Failures are not kept, so the next try asks again.
            if ($answer !== null) {
                Cache::put($cacheKey, $answer, now()->addDays(30));
            }
        }

        return $answer ?: null;
    }

    /**
     * Ask OpenCage. An empty array means "no such address" and null means
     * "no answer".
     *
     * The log never includes the exception or the web address, because both
     * contain the API key.
     *
     * @return array{latitude: float, longitude: float, label: string}|array{}|null
     */
    private function ask(string $address, City $city): ?array
    {
        try {
            $response = Http::connectTimeout(2)->timeout(4)->acceptJson()->get('https://api.opencagedata.com/geocode/v1/json', [
                'key' => config('services.opencage.key'),
                'q' => "{$address}, {$city->name}, Nepal",
                'countrycode' => 'np',
                'proximity' => "{$city->latitude},{$city->longitude}",
                'language' => 'en',
                'limit' => 1,
                'no_annotations' => 1,
                'no_record' => 1,
            ]);
        } catch (ConnectionException) {
            Log::warning('Address lookup could not reach OpenCage.');

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Address lookup was refused by OpenCage.', ['status' => $response->status()]);

            return null;
        }

        $latitude = $response->json('results.0.geometry.lat');
        $longitude = $response->json('results.0.geometry.lng');

        if (! is_numeric($latitude) || ! is_numeric($longitude)
            || in_array($response->json('results.0.components._type'), self::TOO_WIDE, true)
            || $city->distanceInKm((float) $latitude, (float) $longitude) > self::MAX_KM_FROM_CITY) {
            return [];
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'label' => (string) $response->json('results.0.formatted'),
        ];
    }
}
