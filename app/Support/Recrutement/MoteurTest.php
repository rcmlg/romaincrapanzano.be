<?php

namespace App\Support\Recrutement;

use App\Models\Candidature;
use App\Models\Question;
use App\Models\TentativeTest;
use App\Models\Test;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MoteurTest
{
    public static function tentatives(Test $test, Candidature $candidature): Collection
    {
        return TentativeTest::where('test_id', $test->id)
            ->where('candidature_id', $candidature->id)
            ->orderBy('id')
            ->get()
            ->each(fn (TentativeTest $t) => self::regler($t));
    }

    public static function blocage(Test $test, Candidature $candidature): ?string
    {
        if ($candidature->estFinale()) {
            return 'cloturee';
        }

        $tentatives = self::tentatives($test, $candidature);

        if ($tentatives->contains(fn (TentativeTest $t) => $t->rendue_le === null)) {
            return 'en_cours';
        }

        if ($tentatives->count() >= max(1, $test->essais_max)) {
            return 'plus_d_essai';
        }

        if ($test->nombreTire() === 0) {
            return 'sans_question';
        }

        return null;
    }

    public static function commencer(Test $test, Candidature $candidature, string $langue): TentativeTest
    {
        $disponibles = $test->questionsDisponibles()->orderBy('ordre')->orderBy('id')->get();
        $tirees = ($test->melanger ? $disponibles->shuffle() : $disponibles)->take($test->nombreTire());

        $questions = $tirees->map(function (Question $q) use ($test, $langue) {
            $ordre = range(0, max(0, count($q->tr('options', $langue, [])) - 1));

            if ($test->melanger) {
                shuffle($ordre);
            }

            return ['id' => $q->id, 'ordre' => $ordre];
        })->values()->all();

        return TentativeTest::create([
            'test_id' => $test->id,
            'candidature_id' => $candidature->id,
            'langue' => $langue,
            'questions' => $questions,
            'reponses' => [],
            'commencee_le' => now(),
            'expire_le' => $test->duree_minutes ? now()->addMinutes($test->duree_minutes) : null,
        ]);
    }

    public static function presenter(TentativeTest $tentative): array
    {
        $questions = Question::whereIn('id', collect($tentative->questions)->pluck('id'))->get()->keyBy('id');
        $reponses = $tentative->reponses ?? [];

        return collect($tentative->questions)->map(function (array $item, int $i) use ($questions, $reponses, $tentative) {
            $q = $questions->get($item['id']);

            if (! $q) {
                return null;
            }

            $options = $q->tr('options', $tentative->langue, []);
            $choix = $reponses[$item['id']] ?? null;

            return [
                'id' => $q->id,
                'numero' => $i + 1,
                'texte' => $q->tr('texte', $tentative->langue),
                'image' => $q->urlImage(),
                'options' => array_map(fn ($origine) => $options[$origine] ?? '', $item['ordre']),
                'reponse' => $choix === null ? null : array_search($choix, $item['ordre'], true),
            ];
        })->filter()->values()->all();
    }

    public static function repondre(TentativeTest $tentative, int $questionId, ?int $position): bool
    {
        return DB::transaction(function () use ($tentative, $questionId, $position) {
            $fraiche = TentativeTest::lockForUpdate()->find($tentative->id);

            if (! $fraiche || ! $fraiche->estOuverte()) {
                return false;
            }

            $item = collect($fraiche->questions)->firstWhere('id', $questionId);

            if (! $item) {
                return false;
            }

            $reponses = $fraiche->reponses ?? [];

            if ($position === null || ! array_key_exists($position, $item['ordre'])) {
                unset($reponses[$questionId]);
            } else {
                $reponses[$questionId] = $item['ordre'][$position];
            }

            $fraiche->forceFill(['reponses' => $reponses])->save();
            $tentative->setRawAttributes($fraiche->getAttributes(), true);

            return true;
        });
    }

    public static function rendre(TentativeTest $tentative, bool $automatique = false): TentativeTest
    {
        $terminee = DB::transaction(function () use ($tentative, $automatique) {
            $fraiche = TentativeTest::lockForUpdate()->find($tentative->id);

            if ($fraiche->rendue_le) {
                return $fraiche;
            }

            $ids = collect($fraiche->questions)->pluck('id');
            $bonnes = Question::whereIn('id', $ids)->pluck('bonne_reponse', 'id');
            $reponses = $fraiche->reponses ?? [];
            $justes = $ids->filter(fn ($id) => isset($reponses[$id], $bonnes[$id]) && (int) $reponses[$id] === (int) $bonnes[$id])->count();
            $total = $ids->count();

            $fraiche->forceFill([
                'rendue_le' => $automatique && $fraiche->expire_le ? $fraiche->expire_le : now(),
                'automatique' => $automatique,
                'bonnes' => $justes,
                'total' => $total,
                'pourcentage' => $total ? (int) round($justes / $total * 100) : 0,
            ])->save();

            return $fraiche;
        });

        $tentative->setRawAttributes($terminee->getAttributes(), true);

        if ($candidature = Candidature::find($terminee->candidature_id)) {
            Score::recalculer($candidature);
        }

        return $tentative;
    }

    public static function regler(TentativeTest $tentative): TentativeTest
    {
        if ($tentative->rendue_le === null && $tentative->estExpiree()) {
            self::rendre($tentative, automatique: true);
        }

        return $tentative;
    }

    public static function retenue(Test $test, Candidature $candidature): ?TentativeTest
    {
        return self::tentatives($test, $candidature)->whereNotNull('rendue_le')->sortBy('id')->last();
    }

    public static function correction(TentativeTest $tentative): array
    {
        $questions = Question::whereIn('id', collect($tentative->questions)->pluck('id'))->get()->keyBy('id');
        $reponses = $tentative->reponses ?? [];

        return collect($tentative->questions)->map(function (array $item, int $i) use ($questions, $reponses, $tentative) {
            $q = $questions->get($item['id']);

            if (! $q) {
                return null;
            }

            $options = $q->tr('options', $tentative->langue, []);
            $choix = $reponses[$item['id']] ?? null;

            return [
                'numero' => $i + 1,
                'texte' => $q->tr('texte', $tentative->langue),
                'image' => $q->urlImage(),
                'options' => array_map(fn ($o) => $options[$o] ?? '', $item['ordre']),
                'reponse' => $choix === null ? null : array_search($choix, $item['ordre'], true),
                'bonne' => array_search($q->bonne_reponse, $item['ordre'], true),
                'explication' => $q->tr('explication', $tentative->langue),
            ];
        })->filter()->values()->all();
    }
}
