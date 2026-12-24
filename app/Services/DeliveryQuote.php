<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

class DeliveryQuote
{
    public function unavailableReason(Address $address): ?string
    {
        if (!$this->validCoordinates($address->lat, $address->lng)) {
            return 'Address location is missing or invalid. Please select your delivery location on the map and save the address.';
        }

        $store = DB::table('store')->first();
        if (!$store || !$this->validCoordinates($store->latitude, $store->longitude)) {
            return 'Store location is missing or invalid. Please contact support.';
        }

        return null;
    }

    /** Calculate straight-line distance from the currently configured first store. */
    public function forAddress(Address $address): ?array
    {
        $store = DB::table('store')->first();
        if (!$store || !$this->validCoordinates($address->lat, $address->lng)
            || !$this->validCoordinates($store->latitude, $store->longitude)) {
            return null;
        }

        $lat1 = deg2rad((float) $address->lat);
        $lat2 = deg2rad((float) $store->latitude);
        $deltaLat = $lat2 - $lat1;
        $deltaLng = deg2rad((float) $store->longitude - (float) $address->lng);
        $haversine = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLng / 2) ** 2;
        $distance = round(6371 * 2 * asin(sqrt(min(1, max(0, $haversine)))), 2);

        return [
            'distance' => $distance,
            'time' => round(($distance / 30) * 60) . ' min',
            'charge' => round($distance * 5, 2),
        ];
    }

    private function validCoordinates($lat, $lng): bool
    {
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return false;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;
        return is_finite($lat) && is_finite($lng)
            && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180
            && !($lat == 0.0 && $lng == 0.0);
    }
}
