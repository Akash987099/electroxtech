<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Address;
use App\Services\DeliveryQuote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AddressController extends Controller
{
    protected $address;

    public function __construct()
    {
        $this->address = new Address();
    }

    public function addAddress(Request $request)
    {
        $this->normalizeCoordinates($request);
        $validator = Validator::make($request->all(), [
            'country'      => 'nullable|string',
            'state'        => 'nullable|string',
            'district'     => 'nullable|string',
            'tehsil'       => 'nullable|string',
            'block'        => 'nullable|string',
            'village'      => 'nullable|string',
            'address'      => 'required|string',

            // FIXED
            'receiverPerson' => 'required|string',

            'landmark'     => 'nullable|string',
            'receiverContact' => 'nullable|digits_between:10,12',
            'is_default'   => 'required|boolean',

            // FIXED lowercase
            'address_type' => 'required|in:Home,Work,Other',

            // FIXED numeric
            'latitude'     => 'nullable|numeric|between:-90,90',
            'longitude'    => 'nullable|numeric|between:-180,180',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user_id = auth()->id();
        // dd($user_id); 

        if ($request->is_default == 1) {
            Address::where('user_id', $user_id)
                ->update(['is_default' => 0]);
        }

        $distance = 0;
        $time = '0 min';

        if ($request->latitude !== null && $request->longitude !== null) {
            $result = app(DeliveryQuote::class)->forAddress(new Address([
                'lat' => $request->latitude,
                'lng' => $request->longitude,
            ]));
            if ($result) {
                $distance = $result['distance'];
                $time = $result['time'];
            }
        }

        $address = Address::create([
            'user_id'    => $user_id,
            'country'    => $request->country,
            // 'name'    => $request->name,
            'state'      => $request->state,
            'district'   => $request->district,
            'tehsil'     => $request->tehsil,
            'block'      => $request->block,
            'village'    => $request->village,
            'address'    => $request->address,
            'person'     => $request->receiverPerson,
            'contact'    => $request->receiverContact,
            'landmark'    => $request->landmark,
            'is_default' => $request->is_default,
            'distance'   => $distance,
            'time'       => $time,
            'lat'        => $request->latitude,
            'lng'        => $request->longitude,
            'address_type' => $request->address_type,
            'street'      => $request->street,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Address added successfully',
            'data'    => $this->addressResponse($address),
        ], 200);
    }

    public function getDistanceTime($userLat, $userLng)
    {
        $store = DB::table('store')->first();

        if (!$store) {
            return [
                'distance' => 0,
                'time' => '0 min'
            ];
        }

        $earthRadius = 6371;

        $latFrom = deg2rad($userLat);
        $lonFrom = deg2rad($userLng);

        $latTo = deg2rad($store->latitude);
        $lonTo = deg2rad($store->longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(
            sqrt(
                pow(sin($latDelta / 2), 2) +
                cos($latFrom) * cos($latTo) *
                pow(sin($lonDelta / 2), 2)
            )
        );

        $distance = $earthRadius * $angle;
        $distance = round($distance, 2);

        // Avg speed 30 KM/H
        $minutes = round(($distance / 30) * 60);

        return [
            'distance' => $distance,
            'time' => $minutes . ' min'
        ];
    }

    public function updateAddress(Request $request)
    {
        $this->normalizeCoordinates($request);
        // The storefront uses receiverPerson/receiverContact and latitude/longitude.
        // Keep accepting person/contact and lat/lng for existing clients.
        foreach ([
            'receiverPerson' => 'person',
            'receiverContact' => 'contact',
        ] as $alias => $field) {
            if ($request->exists($alias)) {
                $request->merge([$field => $request->input($alias)]);
            }
        }

        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
            'country' => 'sometimes|nullable|string',
            'state' => 'sometimes|nullable|string',
            'district' => 'sometimes|nullable|string',
            'tehsil' => 'sometimes|nullable|string',
            'block' => 'sometimes|nullable|string',
            'village' => 'sometimes|nullable|string',
            'address' => 'sometimes|required|string',
            'person' => 'sometimes|required|string',
            'landmark' => 'sometimes|nullable|string',
            'contact' => 'sometimes|nullable|digits_between:10,12',
            'is_default' => 'sometimes|required|boolean',
            'address_type' => 'sometimes|required|in:Home,Work,Other',
            'street' => 'sometimes|nullable|string',
            'latitude' => 'sometimes|nullable|numeric|between:-90,90',
            'longitude' => 'sometimes|nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user_id = auth()->id();

        $address = Address::where('id', $request->id)
            ->where('user_id', $user_id)
            ->first();

        if (!$address) {
            return response()->json([
                'status'  => false,
                'message' => 'Address not found',
            ], 404);
        }

        $data = $validator->validated();
        unset($data['id']);

        // The database columns are lat/lng; the API accepts latitude/longitude.
        if (array_key_exists('latitude', $data)) {
            $data['lat'] = $data['latitude'];
            unset($data['latitude']);
        }
        if (array_key_exists('longitude', $data)) {
            $data['lng'] = $data['longitude'];
            unset($data['longitude']);
        }

        if (array_key_exists('lat', $data) || array_key_exists('lng', $data)) {
            $lat = array_key_exists('lat', $data) ? $data['lat'] : $address->lat;
            $lng = array_key_exists('lng', $data) ? $data['lng'] : $address->lng;
            $result = $lat !== null && $lng !== null
                ? app(DeliveryQuote::class)->forAddress(new Address(['lat' => $lat, 'lng' => $lng]))
                : null;
            $data['distance'] = $result['distance'] ?? 0;
            $data['time'] = $result['time'] ?? '0 min';
        }

        DB::transaction(function () use ($address, $data, $user_id) {
            if (isset($data['is_default']) && (int) $data['is_default'] === 1) {
                Address::where('user_id', $user_id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => 0]);
            }
            $address->update($data);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Address updated successfully',
            'data'    => $this->addressResponse($address),
        ], 200);
    }

    private function normalizeCoordinates(Request $request): void
    {
        foreach (['lat' => 'latitude', 'lng' => 'longitude'] as $legacy => $field) {
            if (!$request->exists($field) && $request->exists($legacy)) {
                $request->merge([$field => $request->input($legacy)]);
            }
        }
    }

    private function addressResponse(Address $address): array
    {
        $data = $address->toArray();
        $data['latitude'] = $address->lat;
        $data['longitude'] = $address->lng;

        return $data;
    }

    public function deleteAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'      => 'required|integer',
            // 'user_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user_id = auth()->id();

        $address = Address::where('id', $request->id)
            ->where('user_id', $user_id)
            ->first();

        if (!$address) {
            return response()->json([
                'status'  => false,
                'message' => 'Address not found',
            ], 404);
        }

        if ($address->is_default == 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Default address cannot be deleted',
            ], 403);
        }

        $address->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Address deleted successfully',
        ], 200);
    }

    public function userAddress(Request $request)
    {
        $user_id = auth()->id();

        $address = $this->address
            ->where('user_id', $user_id)
            ->orderByRaw('is_default = 1 DESC')
            ->orderBy('id', 'DESC')
            ->get();

        if (!$address) {
            return response()->json([
                'status' => false,
                'message' => 'no record found!'
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Success!',
            'data'   => $address->map(function (Address $item) {
                return $this->addressResponse($item);
            })
        ]);
    }

    public function changeAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user_id = auth()->id();

        $address = Address::where('id', $request->address_id)
            ->where('user_id', $user_id)
            ->first();

        if (!$address) {
            return response()->json([
                'status'  => false,
                'message' => 'Address not found',
            ], 404);
        }

        Address::where('user_id', $user_id)
            ->update(['is_default' => 0]);

        $address->update(['is_default' => 1]);

        return response()->json([
            'status'  => true,
            'message' => 'Default address changed successfully',
            'data'    => $this->addressResponse($address)
        ], 200);
    }
}
