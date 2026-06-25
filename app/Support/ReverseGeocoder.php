<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class ReverseGeocoder
{
    public function lookup(float $latitude, float $longitude): array
    {
        $response = Http::baseUrl(rtrim((string) config('services.nominatim.base_url'), '/'))
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => config('app.name', 'mycard').'/1.0',
            ])
            ->timeout(8)
            ->get('/reverse', [
                'format' => 'jsonv2',
                'lat' => $latitude,
                'lon' => $longitude,
                'zoom' => 14,
                'addressdetails' => 1,
            ])
            ->throw()
            ->json();

        $address = Arr::get($response, 'address', []);
        $city = $address['city']
            ?? $address['town']
            ?? $address['village']
            ?? $address['municipality']
            ?? $address['hamlet']
            ?? null;

        $region = $address['state_code']
            ?? $address['state']
            ?? $address['region']
            ?? null;

        $label = $address['suburb']
            ?? $address['neighbourhood']
            ?? $address['quarter']
            ?? $address['city_district']
            ?? $address['county']
            ?? null;

        return [
            'city' => $city,
            'region' => $region,
            'label' => $label,
            'display_name' => Arr::get($response, 'display_name'),
        ];
    }
}
