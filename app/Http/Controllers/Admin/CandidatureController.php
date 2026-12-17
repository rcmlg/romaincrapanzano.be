<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutCandidature;
use App\Http\Controllers\Controller;
use App\Mail\DecisionCandidature;
use App\Mail\NouveauMessageCandidat;
use App\Models\Candidature;
use App\Models\Offre;
use App\Models\ReponseType;
use App\Models\User;
use App\Support\Localisation;
use App\Support\Recrutement\PresentateurCandidature as P;
use App\Support\Recrutement\Score;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CandidatureController extends Controller
{
    public function index(Request $request): Response
    {
        $statut = $request->enum('statut', StatutCandidature::class);
        $offre = $request->integer('offre') ?: null;
        $recherche = $request->string('q')->trim()->toString();
        $miennes = $request->boolean('miennes');

        $candidatures = Candidature::query()
            ->with(['offre', 'candidat', 'assignee'])
            ->withCount(['messages as non_lus' => fn ($q) => $q->where('du_candidat', true)->whereNull('lu_le')])
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->when($offre, fn ($q) => $q->where('offre_id', $offre))
            ->when($miennes, fn ($q) => $q->where('assignee_a', $request->user()->id))
            ->when($recherche !== '', fn ($q) => $q->whereHas('candidat', fn (Builder $c) => $c
                ->where('nom', 'like', "%{$recherche}%")
                ->orWhere('email', 'like', "%{$recherche}%")))
            ->orderByRaw("case when statut in ('envoyee', 'examen') then 0 else 1 end")
            ->latest()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Candidature $c) => [
                'id' => $c->id,
                'statut' => $c->statut->value,
                'candidat' => $c->candidat->nom,
                'email' => $c->candidat->email,
                'offre' => $c->offre->tr('titre', 'fr') ?? $c->offre->slug,
                'score' => $c->score,
                'score_min' => $c->offre->score_min,
                'assignee' => $c->assignee?->name,
                'non_lus' => $c->non_lus,
                'langue' => $c->langue,
                'envoyee_le' => $c->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/recrutement/Candidatures', [
            'candidatures' => $candidatures,
            'offres' => Offre::query()->latest()->get()->map(fn (Offre $o) => ['id' => $o->id, 'titre' => $o->tr('titre', 'fr') ?? $o->slug]),
            'filtres' => ['statut' => $statut?->value, 'offre' => $offre, 'q' => $recherche, 'miennes' => $miennes],
        ]);
    }

    public function show(Candidature $candidature): Response
    {
        $candidature->load(['offre.tests', 'candidat', 'messages.auteur', 'reponse.formulaire', 'assignee', 'examineePar']);
        $candidature->messages()->where('du_candidat', true)->whereNull('lu_le')->update(['lu_le' => now()]);
        $langue = $candidature->langue;

        return Inertia::render('admin/recrutement/Candidature', [
            'candidature' => [
                'id' => $candidature->id,
                'statut' => $candidature->statut->value,
                'langue' => $langue,
                'score' => $candidature->score,
                'details_score' => $candidature->details_score ?? [],
                'score_min' => $candidature->offre->score_min,
                'notes_internes' => $candidature->notes_internes,
                'assignee_a' => $candidature->assignee_a,
                'examinee_par' => $candidature->examineePar?->name,
                'examinee_le' => $candidature->examinee_le?->toIso8601String(),
                'cloturee_le' => $candidature->cloturee_le?->toIso8601String(),
                'suppression_le' => $candidature->cloturee_le?->copy()->addMonths((int) config('site.candidat.conservation_mois'))->toIso8601String(),
                'messages_verrouilles' => $candidature->messages_verrouilles_le !== null,
                'envoyee_le' => $candidature->created_at->toIso8601String(),
                'consentement_le' => $candidature->consentement_le->toIso8601String(),
                'candidat' => [
                    'nom' => $candidature->candidat->nom,
                    'email' => $candidature->candidat->email,
                    'langue' => $candidature->candidat->langue,
                ],
                'offre' => [
                    'id' => $candidature->offre->id,
                    'titre' => $candidature->offre->tr('titre', 'fr') ?? $candidature->offre->slug,
                    'type' => $candidature->offre->type->value,
                ],
            ],
            'reponses' => P::reponses($candidature),
            'tests' => P::tests($candidature, false),
            'messages' => P::messages($candidature, false),
            'autres' => $candidature->candidat->candidatures()->whereKeyNot($candidature->id)->with('offre')->get()->map(fn (Candidature $c) => [
                'id' => $c->id,
                'offre' => $c->offre->tr('titre', 'fr') ?? $c->offre->slug,
                'statut' => $c->statut->value,
            ]),
            'recruteurs' => User::role(['admin', 'recruteur'])->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'nom' => $u->name]),
            'reponsesTypes' => ReponseType::query()->orderBy('ordre')->get()->map(fn (ReponseType $r) => [
                'id' => $r->id,
                'statut' => $r->statut?->value,
                'titre' => $r->tr('titre', 'fr'),
                'texte' => $r->tr('texte', $langue),
                'langue_ok' => filled($r->contenuPour($langue)['texte'] ?? null),
            ]),
            'droits' => [
                'examiner' => Gate::allows('candidatures.examiner'),
                'supprimer' => Gate::allows('recrutement.gerer'),
            ],
        ]);
    }

    public function update(Request $request, Candidature $candidature): RedirectResponse
    {
        $v = $request->validate([
            'statut' => ['required', Rule::enum(StatutCandidature::class)],
            'notes_internes' => ['nullable', 'string', 'max:10000'],
            'assignee_a' => ['nullable', 'integer', 'exists:users,id'],
            'mot' => ['nullable', 'string', 'max:3000'],
        ]);

        $candidature->fill([
            'statut' => $v['statut'],
            'notes_internes' => $v['notes_internes'] ?? null,
            'assignee_a' => $v['assignee_a'] ?? null,
        ]);

        $decision = $candidature->isDirty('statut') && in_array($candidature->statut, [StatutCandidature::Acceptee, StatutCandidature::Refusee], true);

        if ($candidature->isDirty('statut')) {
            $candidature->fill([
                'examinee_par' => $request->user()->id,
                'examinee_le' => now(),
                'cloturee_le' => $candidature->statut->estFinal() ? ($candidature->cloturee_le ?? now()) : null,
            ]);
        }

        $candidature->save();
        $mot = filled($v['mot'] ?? null) ? trim($v['mot']) : null;

        if ($mot) {
            $candidature->messages()->create(['user_id' => $request->user()->id, 'contenu' => $mot]);
        }

        $message = 'Candidature mise à jour.';

        if ($decision) {
            $message = $this->envoyer($candidature, new DecisionCandidature($candidature->load('offre', 'candidat'), $this->urlCandidat($candidature), $mot))
                ? 'Décision enregistrée et envoyée par e-mail.'
                : 'Décision enregistrée, mais l\'e-mail n\'a pas pu partir.';
        } elseif ($mot) {
            $message = $this->envoyer($candidature, new NouveauMessageCandidat($candidature->load('offre', 'candidat'), $this->urlCandidat($candidature)))
                ? 'Candidature mise à jour, message envoyé.'
                : 'Candidature mise à jour, mais l\'e-mail n\'a pas pu partir.';
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    public function message(Request $request, Candidature $candidature): RedirectResponse
    {
        $v = $request->validate(['contenu' => ['required', 'string', 'max:3000']]);
        $candidature->messages()->create(['user_id' => $request->user()->id, 'contenu' => trim($v['contenu'])]);

        $envoye = $this->envoyer($candidature, new NouveauMessageCandidat($candidature->load('offre', 'candidat'), $this->urlCandidat($candidature)));
        Inertia::flash('toast', $envoye
            ? ['type' => 'success', 'message' => 'Message envoyé. Le candidat est prévenu par e-mail.']
            : ['type' => 'warning', 'message' => 'Message enregistré, mais l\'e-mail n\'a pas pu partir.']);

        return back();
    }

    public function verrou(Candidature $candidature): RedirectResponse
    {
        $candidature->update(['messages_verrouilles_le' => $candidature->messages_verrouilles_le ? null : now()]);
        Inertia::flash('toast', ['type' => 'success', 'message' => $candidature->messages_verrouilles_le ? 'Le candidat ne peut plus écrire.' : 'Le candidat peut de nouveau écrire.']);

        return back();
    }

    public function score(Candidature $candidature): RedirectResponse
    {
        Score::recalculer($candidature);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Score recalculé.']);

        return back();
    }

    public function destroy(Candidature $candidature): RedirectResponse
    {
        $candidat = $candidature->candidat;
        $candidature->supprimerAvecDonnees();

        if (! $candidat->candidatures()->exists()) {
            $candidat->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Candidature et données supprimées.']);

        return to_route('admin.recrutement.candidatures.index');
    }

    protected function urlCandidat(Candidature $candidature): string
    {
        return Localisation::url('candidat.candidature', ['candidature' => $candidature->id], $candidature->candidat->langue);
    }

    protected function envoyer(Candidature $candidature, $mail): bool
    {
        try {
            Mail::to($candidature->candidat->email)->locale($candidature->candidat->langue)->send($mail);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
