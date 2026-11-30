<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Categorie;
use App\Enums\Etat;
use App\Enums\Secteur;
use App\Enums\Statut;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjetRequest;
use App\Jobs\GenererImagesPartage;
use App\Models\Projet;
use App\Services\ImagesPartage;
use App\Services\Traducteur;
use App\Support\Localisation;
use App\Support\PresentateurProjet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjetController extends Controller
{
    public const CHAMPS_TRADUITS = ['accroche', 'description', 'role', 'slug'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Projet::class);

        $recherche = $request->string('q')->trim()->toString();
        $statut = $request->enum('statut', Statut::class);
        $categorie = $request->enum('categorie', Categorie::class);

        $projets = Projet::query()
            ->with('auteur')
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->when($categorie, fn ($q) => $q->where('categorie', $categorie))
            ->when($recherche !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%{$recherche}%")
                ->orWhere('client', 'like', "%{$recherche}%")))
            ->ordonnes()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Projet $p) => [
                ...self::resume($p),
                'client' => $p->client,
                'auteur' => $p->auteur?->name,
                'mis_en_avant' => $p->mis_en_avant,
            ]);

        return Inertia::render('admin/projets/Index', [
            'projets' => $projets,
            'filtres' => ['q' => $recherche, 'statut' => $statut?->value, 'categorie' => $categorie?->value],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Projet::class);

        return Inertia::render('admin/projets/Formulaire', [
            'projet' => null,
            ...$this->options(),
            'droits' => ['modifier' => true, 'traduire' => Gate::allows('projets.traduire'), 'publier' => false, 'supprimer' => false, 'photos' => false],
        ]);
    }

    public function store(ProjetRequest $request): RedirectResponse
    {
        Gate::authorize('create', Projet::class);

        $projet = Projet::create([
            ...$this->donneesCompletes($request),
            'statut' => Statut::Brouillon,
            'auteur_id' => $request->user()->id,
        ]);

        $this->toast('Brouillon créé. Ajoute les photos et les traductions.');

        return to_route('admin.projets.edit', $projet);
    }

    public function edit(Projet $projet): Response
    {
        Gate::authorize('view', $projet);

        return Inertia::render('admin/projets/Formulaire', [
            'projet' => $this->versFormulaire($projet->load('photos')),
            ...$this->options(),
            'droits' => [
                'modifier' => Gate::allows('update', $projet),
                'traduire' => Gate::allows('translate', $projet),
                'publier' => Gate::allows('publish', $projet),
                'supprimer' => Gate::allows('delete', $projet),
                'photos' => Gate::allows('managePhotos', $projet),
            ],
        ]);
    }

    public function update(Request $request, Projet $projet): RedirectResponse
    {
        if (Gate::allows('update', $projet)) {
            $this->remplir($projet, $this->donneesCompletes(app(ProjetRequest::class)));
        } elseif (Gate::allows('translate', $projet)) {
            $this->remplir($projet, $this->donneesTraduction($request, $projet));
        } else {
            abort(403);
        }

        if ($projet->statut === Statut::Publie && ($manquantes = $projet->languesIncompletes())) {
            return back()->withErrors(['publication' => $this->messageLangues($manquantes)]);
        }

        $projet->save();

        if ($projet->statut === Statut::Publie && $projet->wasChanged()) {
            GenererImagesPartage::dispatch($projet);
        }

        $this->toast('Projet enregistré.');

        return back();
    }

    public function publier(Projet $projet): RedirectResponse
    {
        Gate::authorize('publish', $projet);

        if ($manquantes = $projet->languesIncompletes()) {
            return back()->withErrors(['publication' => $this->messageLangues($manquantes)]);
        }

        $projet->update([
            'statut' => Statut::Publie,
            'publie_le' => $projet->publie_le ?? now(),
        ]);

        GenererImagesPartage::dispatch($projet);
        $this->toast('Projet publié. Les images de partage sont en cours de génération.');

        return back();
    }

    public function depublier(Projet $projet): RedirectResponse
    {
        Gate::authorize('publish', $projet);

        $projet->update(['statut' => Statut::Brouillon]);
        $this->toast('Projet repassé en brouillon.');

        return back();
    }

    public function destroy(Projet $projet): RedirectResponse
    {
        Gate::authorize('delete', $projet);

        $projet->photos->each->delete();
        Storage::disk('public')->deleteDirectory("partage/{$projet->id}");
        $projet->delete();

        $this->toast('Projet supprimé.');

        return to_route('admin.projets.index');
    }

    public function images(Projet $projet, ImagesPartage $images): RedirectResponse
    {
        abort_unless(Gate::any(['update', 'publish'], $projet), 403);

        $images->generer($projet);
        $this->toast('Images de partage régénérées.');

        return back();
    }

    public static function resume(Projet $projet): array
    {
        return [
            'id' => $projet->id,
            'nom' => $projet->nom,
            'categorie' => $projet->categorie->value,
            'secteur' => $projet->secteur->value,
            'avancement' => $projet->avancement,
            'etat' => $projet->etat->value,
            'statut' => $projet->statut->value,
            'modifie_le' => $projet->updated_at->toIso8601String(),
            'langues_incompletes' => $projet->languesIncompletes(),
            'a_confirmer' => filled($projet->notes_internes),
        ];
    }

    protected function remplir(Projet $projet, array $donnees): void
    {
        $projet->fill(Arr::except($donnees, self::CHAMPS_TRADUITS));

        foreach (Arr::only($donnees, self::CHAMPS_TRADUITS) as $champ => $traductions) {
            $projet->replaceTranslations($champ, $traductions);
        }
    }

    protected function donneesCompletes(ProjetRequest $request): array
    {
        $v = $request->validated();
        $donnees = Arr::except($v, self::CHAMPS_TRADUITS);

        $donnees['technologies'] = array_values($v['technologies'] ?? []);
        $donnees['mis_en_avant'] = (bool) ($v['mis_en_avant'] ?? false);
        $donnees['ordre'] = (int) ($v['ordre'] ?? 0);

        foreach (self::CHAMPS_TRADUITS as $champ) {
            $donnees[$champ] = array_filter($v[$champ] ?? [], fn ($t) => filled($t));
        }

        return $donnees;
    }

    protected function donneesTraduction(Request $request, Projet $projet): array
    {
        $autres = array_values(array_diff(Localisation::locales(), [config('app.fallback_locale')]));
        $regles = [];

        foreach ($autres as $l) {
            $regles["accroche.{$l}"] = ['nullable', 'string', 'max:200'];
            $regles["description.{$l}"] = ['nullable', 'string', 'max:20000'];
            $regles["role.{$l}"] = ['nullable', 'string', 'max:150'];
        }

        $v = $request->validate($regles);
        $donnees = [];

        foreach (['accroche', 'description', 'role'] as $champ) {
            $valeurs = $projet->getTranslations($champ);

            foreach ($autres as $l) {
                $valeurs[$l] = $v[$champ][$l] ?? null;
            }

            $donnees[$champ] = array_filter($valeurs, fn ($t) => filled($t));
        }

        return $donnees;
    }

    protected function versFormulaire(Projet $projet): array
    {
        $parLangue = fn (callable $valeur) => collect(Localisation::locales())
            ->mapWithKeys(fn ($l) => [$l => $valeur($l)])
            ->all();

        return [
            'id' => $projet->id,
            'nom' => $projet->nom,
            'client' => $projet->client,
            'categorie' => $projet->categorie->value,
            'secteur' => $projet->secteur->value,
            'avancement' => $projet->avancement,
            'etat' => $projet->etat->value,
            'technologies' => $projet->technologies ?? [],
            'annee_debut' => $projet->annee_debut,
            'annee_fin' => $projet->annee_fin,
            'lien' => $projet->lien,
            'mis_en_avant' => $projet->mis_en_avant,
            'ordre' => $projet->ordre,
            'notes_internes' => $projet->notes_internes,
            'statut' => $projet->statut->value,
            'publie_le' => $projet->publie_le?->toIso8601String(),
            'langues_incompletes' => $projet->languesIncompletes(),
            'url_publique' => $projet->estPublie() ? PresentateurProjet::url($projet, 'fr') : null,
            ...collect(self::CHAMPS_TRADUITS)
                ->mapWithKeys(fn ($c) => [$c => $parLangue(fn ($l) => (string) $projet->getTranslation($c, $l, false))])
                ->all(),
            'photos' => $projet->photos->map(fn ($p) => [
                'id' => $p->id,
                'url' => $p->url(),
                'alt' => (string) $p->getTranslation('alt', 'fr', false),
                'largeur' => $p->largeur,
                'hauteur' => $p->hauteur,
            ]),
            'images_partage' => $projet->images_generees_le ? [
                'og' => $parLangue(fn ($l) => $projet->urlImagePartage('og', $l)),
                'story' => $parLangue(fn ($l) => $projet->urlImagePartage('story', $l)),
            ] : null,
        ];
    }

    protected function options(): array
    {
        return [
            'secteurs' => array_column(Secteur::cases(), 'value'),
            'etats' => array_column(Etat::cases(), 'value'),
            'traductionDisponible' => app(Traducteur::class)->disponible(),
        ];
    }

    protected function messageLangues(array $langues): string
    {
        return 'Accroche et présentation à compléter en : '.strtoupper(implode(', ', $langues)).'.';
    }

    protected function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
