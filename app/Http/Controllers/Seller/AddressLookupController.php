<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\AddressLookupRequest;
use App\Models\City;
use App\Services\AddressLookup;
use Illuminate\Http\JsonResponse;

class AddressLookupController extends Controller
{
    /**
     * Tell the seller whether their address can be found on the map. The
     * coordinates themselves are saved by the server with the listing.
     */
    public function __invoke(AddressLookupRequest $request, AddressLookup $addressLookup): JsonResponse
    {
        $place = $addressLookup->find($request->validated('address'), City::findOrFail($request->validated('city_id')));

        return response()->json(['found' => $place !== null, 'label' => $place['label'] ?? null]);
    }
}
