<?php

namespace App\Http\Controllers;

use App\Support\EncounterRepository;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request, EncounterRepository $repository)
    {
        return view('history.index', [
            'encounters' => $repository->search($request->string('q')->toString() ?: null),
            'query' => $request->string('q')->toString(),
        ]);
    }
}
