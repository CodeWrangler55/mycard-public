<?php

namespace App\Http\Controllers;

use App\Support\EncounterRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicLandingController extends Controller
{
    public function show(string $token, EncounterRepository $repository)
    {
        $encounter = $repository->markPublicPageOpened($token);

        abort_unless($encounter, 404);

        return view('public.landing', [
            'encounter' => $encounter,
            'owner' => config('mycard.owner'),
        ]);
    }

    public function contact(string $token, EncounterRepository $repository)
    {
        $encounter = $repository->findByToken($token);

        abort_unless($encounter, 404);

        $filename = Str::of($encounter['contact']['first_name'] ?? 'mycard-contact')
            ->slug()
            ->append('-owner-contact.json')
            ->toString();

        return response()->json([
            'name' => config('mycard.owner.name'),
            'role' => config('mycard.owner.role'),
            'tagline' => config('mycard.owner.tagline'),
            'email' => config('mycard.owner.email'),
            'phone' => config('mycard.owner.phone'),
            'website' => config('mycard.owner.website'),
            'linkedin' => config('mycard.owner.linkedin'),
            'booking' => config('mycard.owner.booking'),
        ])->withHeaders([
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
