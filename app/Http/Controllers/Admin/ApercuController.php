<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Projet;
use App\Support\Apercu;
use App\Support\Localisation;
use App\Support\PresentateurProjet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApercuController extends Controller
{
    public function store(Request $request, ?Projet $projet = null): RedirectResponse
    {
        Gate::authorize('viewAny', Projet::class);

        $request->session()->put(Apercu::CLE_SESSION, true);

        return redirect($projet?->exists
            ? PresentateurProjet::url($projet, 'fr')
            : Localisation::url('accueil', [], 'fr'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(Apercu::CLE_SESSION);

        return to_route('admin.tableau-de-bord');
    }
}
