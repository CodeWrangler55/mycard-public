<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\EncounterRepository;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Request $request, EncounterRepository $repository)
    {
        $activeEncounter = null;
        $activeSvg = null;
        $activePublicUrl = null;

        if ($request->filled('active')) {
            $activeEncounter = $repository->find($request->string('active')->toString());
        }

        if ($activeEncounter) {
            $activePublicUrl = rtrim(config('mycard.base_url'), '/').'/j/'.$activeEncounter['public_page']['token'];
            $activeSvg = (new SvgWriter())->write(new QrCode($activePublicUrl))->getString();
        }

        return view('dashboard', [
            'activeEncounter' => $activeEncounter,
            'activeSvg' => $activeSvg,
            'activePublicUrl' => $activePublicUrl,
            'pendingCount' => count($repository->pendingReview()),
            'recentEncounters' => array_slice($repository->all(), 0, 6),
        ]);
    }

    public function createQrEncounter(Request $request, EncounterRepository $repository)
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'accuracy_meters' => ['nullable', 'numeric'],
        ]);

        $encounter = $repository->create([
            'source' => 'my_qr_first',
            'status' => 'awaiting_details',
            'capture_timestamp_utc' => now()->toIso8601String(),
            'capture' => [
                'label' => $data['label'] ?? null,
                'city' => $data['city'] ?? null,
                'region' => $data['region'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'accuracy_meters' => $data['accuracy_meters'] ?? null,
            ],
            'public_page' => [
                'token' => Str::random(32),
                'opened_at' => null,
                'open_count' => 0,
            ],
        ]);

        return redirect()->route('dashboard', ['active' => $encounter['encounter_id']]);
    }

    public function presence(string $encounterId, EncounterRepository $repository)
    {
        $encounter = $repository->find($encounterId);

        abort_unless($encounter, 404);

        return response()->json([
            'opened_at' => $encounter['public_page']['opened_at'] ?? null,
            'open_count' => $encounter['public_page']['open_count'] ?? 0,
        ]);
    }
}
