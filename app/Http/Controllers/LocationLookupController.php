<?php

namespace App\Http\Controllers;

use App\Support\ReverseGeocoder;
use Illuminate\Http\Request;

class LocationLookupController extends Controller
{
    public function __invoke(Request $request, ReverseGeocoder $geocoder)
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
        ]);

        $location = $geocoder->lookup((float) $data['latitude'], (float) $data['longitude']);

        return response()->json($location);
    }
}
