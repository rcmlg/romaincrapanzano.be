<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Statut;
use App\Http\Controllers\Controller;
use App\Jobs\GenererImagesPartage;
use App\Models\Photo;
use App\Models\Projet;
use App\Services\TraitementPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class PhotoController extends Controller
{
    public function store(Request $request, Projet $projet, TraitementPhoto $traitement): RedirectResponse
    {
        Gate::authorize('managePhotos', $projet);

        $request->validate([
            'photos' => ['required', 'array', 'max:12'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);

        $ordre = (int) $projet->photos()->max('ordre');

        foreach ($request->file('photos') as $fichier) {
            $projet->photos()->create([
                ...$traitement->enregistrer($fichier, "photos/{$projet->id}"),
                'ordre' => ++$ordre,
            ]);
        }

        $this->apresChangement($projet);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Photos ajoutées et compressées.']);

        return back();
    }

    public function update(Request $request, Projet $projet, Photo $photo): RedirectResponse
    {
        Gate::authorize('managePhotos', $projet);
        abort_unless($photo->projet_id === $projet->id, 404);

        $v = $request->validate(['alt' => ['nullable', 'string', 'max:200']]);

        $photo->setTranslation('alt', 'fr', (string) ($v['alt'] ?? ''))->save();
        $this->apresChangement($projet);

        return back();
    }

    public function ordonner(Request $request, Projet $projet): RedirectResponse
    {
        Gate::authorize('managePhotos', $projet);

        $ids = $request->validate(['ordre' => ['required', 'array'], 'ordre.*' => ['integer']])['ordre'];

        foreach ($ids as $position => $id) {
            $projet->photos()->whereKey($id)->update(['ordre' => $position + 1]);
        }

        $this->apresChangement($projet);

        return back();
    }

    public function destroy(Projet $projet, Photo $photo): RedirectResponse
    {
        Gate::authorize('managePhotos', $projet);
        abort_unless($photo->projet_id === $projet->id, 404);

        $photo->delete();
        $this->apresChangement($projet);

        return back();
    }

    protected function apresChangement(Projet $projet): void
    {
        $projet->touch();

        if ($projet->statut === Statut::Publie) {
            GenererImagesPartage::dispatch($projet);
        }
    }
}
