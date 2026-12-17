<?php

namespace App\Http\Controllers;

use App\Models\Candidat;
use App\Support\Localisation;
use App\Support\Recrutement\AccesCandidat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class AccesCandidatController extends Controller
{
    public function code(Request $request): RedirectResponse
    {
        $v = $request->validate(['email' => ['required', 'email', 'max:255']], [], ['email' => trans('recrutement.postuler.email')]);
        $candidat = Candidat::where('email', Candidat::normaliserEmail($v['email']))->first();

        if ($candidat) {
            try {
                AccesCandidat::envoyerCode($candidat);
            } catch (Throwable $e) {
                report($e);

                return back()->withErrors(['email' => trans('recrutement.acces.envoi_impossible')]);
            }
        }

        return back()->with('code_envoye', Candidat::normaliserEmail($v['email']));
    }

    public function connexion(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'string', 'max:12'],
            'rester' => ['boolean'],
        ]);

        $candidat = AccesCandidat::verifierCode($v['email'], $v['code']);

        if (! $candidat) {
            return back()
                ->withErrors(['code' => trans('recrutement.acces.code_invalide')])
                ->with('code_envoye', Candidat::normaliserEmail($v['email']));
        }

        AccesCandidat::connecter($request, $candidat);
        Inertia::flash('toast', ['type' => 'success', 'message' => trans('recrutement.acces.connecte')]);

        return ($v['rester'] ?? false) ? back() : redirect(Localisation::url('candidat.dossier'));
    }

    public function lien(Request $request): RedirectResponse
    {
        $v = $request->validate(['email' => ['required', 'email', 'max:255']], [], ['email' => trans('recrutement.postuler.email')]);
        $candidat = AccesCandidat::actuel($request) ?? Candidat::where('email', Candidat::normaliserEmail($v['email']))->first();

        if ($candidat) {
            try {
                AccesCandidat::envoyerLien($candidat);
            } catch (Throwable $e) {
                report($e);

                return back()->withErrors(['email' => trans('recrutement.acces.envoi_impossible')]);
            }
        }

        return back()->with('lien_envoye', true);
    }

    public function ouvrir(Request $request, string $jeton): RedirectResponse
    {
        $candidat = AccesCandidat::parLien($jeton);

        if (! $candidat) {
            return redirect(Localisation::url('candidat.dossier'))->with('lien_invalide', true);
        }

        AccesCandidat::connecter($request, $candidat);

        return redirect(Localisation::url('candidat.dossier'));
    }

    public function deconnexion(Request $request): RedirectResponse
    {
        AccesCandidat::deconnecter($request, $request->boolean('partout'));
        Inertia::flash('toast', ['type' => 'success', 'message' => trans('recrutement.acces.deconnecte')]);

        return redirect(Localisation::url('candidat.dossier'));
    }
}
