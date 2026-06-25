<?php

namespace App\Http\Controllers;

use App\Support\EncounterRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ReviewController extends Controller
{
    public function index(EncounterRepository $repository)
    {
        return view('review.index', [
            'encounters' => $repository->pendingReview(),
        ]);
    }

    public function show(string $encounterId, EncounterRepository $repository)
    {
        $encounter = $repository->find($encounterId);

        abort_unless($encounter, 404);

        return view('review.show', [
            'encounter' => $encounter,
            'previousEncounters' => $repository->previousEncountersFor($encounter),
        ]);
    }

    public function image(string $encounterId, EncounterRepository $repository)
    {
        $encounter = $repository->find($encounterId);

        abort_unless($encounter && ($encounter['card_image']['path'] ?? null), 404);
        abort_unless(File::exists($encounter['card_image']['path']), 404);

        return response()->file($encounter['card_image']['path']);
    }
}
