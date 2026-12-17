<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ExigeCandidat;
use App\Models\TentativeTest;
use App\Models\Test;
use App\Support\Localisation;
use App\Support\Recrutement\MoteurTest;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TestCandidatController extends Controller
{
    use ExigeCandidat;

    public function intro(Request $request, Seo $seo, int $candidature, int $test): Response
    {
        $c = $this->candidatureDe($request, $candidature);
        $t = $this->testDe($c->offre->tests, $test);
        $tentatives = MoteurTest::tentatives($t, $c);
        $seo->titre($t->tr('titre', $c->langue))->indexer(false);

        return Inertia::render('site/recrutement/TestIntro', [
            'test' => [
                'id' => $t->id,
                'titre' => $t->tr('titre', $c->langue),
                'intro' => $t->tr('intro', $c->langue),
                'duree_minutes' => $t->duree_minutes,
                'questions' => $t->nombreTire(),
                'seuil' => $t->seuil,
                'essais_max' => $t->essais_max,
                'essais_utilises' => $tentatives->count(),
                'langues' => $t->langues ?: ['fr'],
                'langue' => in_array($c->langue, $t->langues ?? [], true) ? $c->langue : (($t->langues ?? ['fr'])[0]),
            ],
            'tentatives' => $tentatives->map(fn (TentativeTest $x) => [
                'id' => $x->id,
                'rendue_le' => $x->rendue_le?->toIso8601String(),
                'pourcentage' => $x->pourcentage,
                'bonnes' => $x->bonnes,
                'total' => $x->total,
                'url' => Localisation::url('candidat.tentative', ['tentative' => $x->id]),
            ])->values(),
            'blocage' => MoteurTest::blocage($t, $c),
            'offre' => $c->offre->tr('titre', $c->langue),
            'liens' => [
                'candidature' => Localisation::url('candidat.candidature', ['candidature' => $c->id]),
                'commencer' => Localisation::url('candidat.test.commencer', ['candidature' => $c->id, 'test' => $t->id]),
            ],
            'textes' => trans('recrutement'),
        ]);
    }

    public function commencer(Request $request, int $candidature, int $test): RedirectResponse
    {
        $c = $this->candidatureDe($request, $candidature);
        $t = $this->testDe($c->offre->tests, $test);

        if ($blocage = MoteurTest::blocage($t, $c)) {
            return back()->withErrors(['test' => trans("recrutement.test.blocage.{$blocage}")]);
        }

        $v = $request->validate(['langue' => ['required', Rule::in($t->langues ?: ['fr'])]]);
        $tentative = MoteurTest::commencer($t, $c, $v['langue']);

        return redirect(Localisation::url('candidat.tentative', ['tentative' => $tentative->id]));
    }

    public function passer(Request $request, Seo $seo, int $tentative): Response
    {
        $x = $this->tentativeDe($request, $tentative);
        MoteurTest::regler($x);
        $test = $x->test;
        $c = $x->candidature;
        $seo->titre($test->tr('titre', $x->langue))->indexer(false);

        $restants = max(0, $test->essais_max - MoteurTest::tentatives($test, $c)->count());

        return Inertia::render('site/recrutement/Test', [
            'tentative' => [
                'id' => $x->id,
                'titre' => $test->tr('titre', $x->langue),
                'langue' => $x->langue,
                'rendue' => $x->rendue_le !== null,
                'automatique' => $x->automatique,
                'expire_le' => $x->expire_le?->toIso8601String(),
                'maintenant' => now()->toIso8601String(),
                'bonnes' => $x->bonnes,
                'total' => $x->total,
                'pourcentage' => $x->pourcentage,
                'seuil' => $test->seuil,
                'essais_restants' => $restants,
            ],
            'questions' => $x->rendue_le ? [] : MoteurTest::presenter($x),
            'liens' => [
                'repondre' => Localisation::url('candidat.tentative.reponse', ['tentative' => $x->id]),
                'rendre' => Localisation::url('candidat.tentative.rendre', ['tentative' => $x->id]),
                'test' => Localisation::url('candidat.test', ['candidature' => $c->id, 'test' => $test->id]),
                'candidature' => Localisation::url('candidat.candidature', ['candidature' => $c->id]),
            ],
            'textes' => trans('recrutement'),
        ]);
    }

    public function repondre(Request $request, int $tentative): JsonResponse
    {
        $x = $this->tentativeDe($request, $tentative);
        $v = $request->validate([
            'question' => ['required', 'integer'],
            'position' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $ok = MoteurTest::repondre($x, (int) $v['question'], isset($v['position']) ? (int) $v['position'] : null);

        return response()->json(['ok' => $ok], $ok ? 200 : 409);
    }

    public function rendre(Request $request, int $tentative): RedirectResponse
    {
        $x = $this->tentativeDe($request, $tentative);
        MoteurTest::rendre($x, automatique: $x->estExpiree());

        return redirect(Localisation::url('candidat.tentative', ['tentative' => $x->id]));
    }

    protected function testDe($tests, int $id): Test
    {
        return $tests->firstWhere('id', $id) ?? abort(404);
    }

    protected function tentativeDe(Request $request, int $id): TentativeTest
    {
        $candidat = $this->candidat($request);

        return TentativeTest::query()
            ->with(['test', 'candidature'])
            ->whereHas('candidature', fn ($q) => $q->where('candidat_id', $candidat->id))
            ->findOrFail($id);
    }
}
