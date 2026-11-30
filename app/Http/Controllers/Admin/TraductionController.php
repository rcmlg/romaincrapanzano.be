<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Traducteur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class TraductionController extends Controller
{
    public function __invoke(Request $request, Traducteur $traducteur): JsonResponse
    {
        Gate::authorize('projets.traduire');

        $source = $request->validate([
            'accroche' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'role' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            return response()->json(['traductions' => $traducteur->traduire($source)]);
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
