<?php

namespace Tests\Feature;

use App\Enums\StatutCandidature;
use App\Mail\CodeAccesCandidat;
use App\Mail\DecisionCandidature;
use App\Mail\LienDossierCandidat;
use App\Mail\NouveauMessageCandidat;
use App\Models\BanqueQuestions;
use App\Models\Candidat;
use App\Models\Candidature;
use App\Models\Formulaire;
use App\Models\Offre;
use App\Models\ReponseFormulaire;
use App\Models\TentativeTest;
use App\Models\Test;
use App\Models\User;
use App\Support\Localisation;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecrutementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        Mail::fake();
    }

    protected function formulaire(array $surcharge = []): Formulaire
    {
        return Formulaire::create([
            'nom' => 'Motivation',
            'slug' => 'motivation',
            'langue' => 'fr',
            'statut' => 'publie',
            'public' => true,
            'champs' => [
                ['id' => 'pourquoi', 'type' => 'zone', 'libelle' => 'Pourquoi ?', 'obligatoire' => true, 'largeur' => 'pleine', 'min' => null, 'max' => null],
                ['id' => 'dispo', 'type' => 'choix', 'libelle' => 'Disponible ?', 'obligatoire' => false, 'largeur' => 'pleine', 'options' => ['Oui', 'Non']],
            ],
            'traductions' => [],
            'reglages' => [],
            ...$surcharge,
        ]);
    }

    protected function offre(array $surcharge = []): Offre
    {
        return Offre::create([
            'slug' => 'moderateur',
            'mode' => 'continue',
            'statut' => 'ouverte',
            'type' => 'benevolat',
            'teletravail' => 'distance',
            'temps' => 'flexible',
            'langues' => ['fr'],
            'contenu' => ['fr' => ['titre' => 'Modérateur de jeu', 'resume' => 'Aide la communauté.', 'description' => 'Tu modères le serveur.']],
            ...$surcharge,
        ]);
    }

    protected function creerTest(): Test
    {
        $banque = BanqueQuestions::create(['slug' => 'culture', 'contenu' => ['fr' => ['nom' => 'Culture']]]);

        foreach ([['2 + 2 ?', ['3', '4'], 1], ['Capitale de la Belgique ?', ['Bruxelles', 'Liège'], 0]] as $i => [$texte, $options, $bonne]) {
            $banque->questions()->create(['contenu' => ['fr' => ['texte' => $texte, 'options' => $options]], 'bonne_reponse' => $bonne, 'ordre' => $i]);
        }

        $test = Test::create(['slug' => 'culture', 'langues' => ['fr'], 'contenu' => ['fr' => ['titre' => 'Culture']], 'essais_max' => 1, 'seuil' => 50, 'melanger' => false, 'duree_minutes' => 10]);
        $test->banques()->sync([$banque->id]);

        return $test;
    }

    protected function postuler(Offre $offre, array $donnees = []): TestResponse
    {
        return $this->post(Localisation::url('recrutement.postuler', ['slug' => $offre->slug], 'fr'), [
            'nom' => 'Alex Test',
            'email' => 'alex@example.test',
            'consentement' => true,
            'reponses' => ['pourquoi' => str_repeat('Motivé. ', 20), 'dispo' => 'Oui'],
            ...$donnees,
        ]);
    }

    protected function connecteAvec(TestResponse $reponse): static
    {
        $cookie = $reponse->getCookie(config('site.candidat.cookie'));
        $this->assertNotNull($cookie);

        return $this->withCookie(config('site.candidat.cookie'), $cookie->getValue());
    }

    protected function recruteur(string $role = 'recruteur'): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    public function test_un_formulaire_public_enregistre_une_reponse_et_refuse_les_robots(): void
    {
        $formulaire = $this->formulaire();
        $url = Localisation::url('formulaires.show', ['slug' => $formulaire->slug], 'fr');

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('site/Formulaire')->where('formulaire.nom', 'Motivation'));
        $this->post($url, ['reponses' => ['pourquoi' => 'Parce que.'], 'consentement' => true])->assertRedirect();
        $this->post($url, ['reponses' => ['pourquoi' => 'Spam'], 'consentement' => true, 'site_web' => 'http://spam.test'])->assertRedirect();
        $this->post($url, ['reponses' => [], 'consentement' => true])->assertSessionHasErrors('reponses.pourquoi');

        $this->assertSame(1, ReponseFormulaire::count());
        $this->assertSame('Parce que.', ReponseFormulaire::first()->donnees['pourquoi']);
    }

    public function test_un_brouillon_de_formulaire_est_introuvable(): void
    {
        $formulaire = $this->formulaire(['statut' => 'brouillon']);

        $this->get(Localisation::url('formulaires.show', ['slug' => $formulaire->slug], 'fr'))->assertNotFound();
    }

    public function test_une_candidature_cree_le_dossier_et_envoie_le_lien(): void
    {
        $offre = $this->offre(['formulaire_id' => $this->formulaire(['public' => false])->id]);

        $this->get(Localisation::url('recrutement.index', [], 'fr'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('offres', 1));

        $reponse = $this->postuler($offre)->assertRedirect();

        $candidature = Candidature::firstOrFail();
        $this->assertSame(StatutCandidature::Envoyee, $candidature->statut);
        $this->assertNotNull($candidature->score);
        $this->assertNotNull($candidature->consentement_le);
        Mail::assertSent(LienDossierCandidat::class, fn ($m) => $m->confirmation && $m->hasTo('alex@example.test'));

        $this->connecteAvec($reponse)
            ->get(Localisation::url('candidat.dossier', [], 'fr'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('site/recrutement/Dossier')->has('candidatures', 1))
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_le_consentement_est_obligatoire(): void
    {
        $offre = $this->offre();

        $this->postuler($offre, ['consentement' => false])->assertSessionHasErrors('consentement');
        $this->assertSame(0, Candidature::count());
    }

    public function test_une_offre_fermee_refuse_les_candidatures(): void
    {
        $offre = $this->offre(['mode' => 'session', 'ferme_le' => now()->subHour()]);

        $this->postuler($offre)->assertSessionHasErrors('offre');
        $this->assertSame(0, Candidature::count());
    }

    public function test_un_email_connu_doit_etre_confirme_par_code(): void
    {
        $offre = $this->offre();
        $autre = $this->offre(['slug' => 'testeur']);
        $this->postuler($offre);
        $this->flushSession();

        $this->postuler($autre)->assertSessionHasErrors('email');
        $this->assertSame(1, Candidature::count());

        $this->post(Localisation::url('candidat.code', [], 'fr'), ['email' => 'ALEX@example.test'])->assertRedirect();

        $code = null;
        Mail::assertSent(CodeAccesCandidat::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });

        $mauvais = $code === '000000' ? '111111' : '000000';
        $this->post(Localisation::url('candidat.connexion', [], 'fr'), ['email' => 'alex@example.test', 'code' => $mauvais])->assertSessionHasErrors('code');

        $connexion = $this->post(Localisation::url('candidat.connexion', [], 'fr'), ['email' => 'alex@example.test', 'code' => $code, 'rester' => true]);
        $connexion->assertSessionHasNoErrors();

        $this->connecteAvec($connexion)->postuler($autre)->assertSessionHasNoErrors();
        $this->assertSame(2, Candidature::count());
        $this->assertSame(1, Candidat::count());
    }

    public function test_une_demande_de_code_pour_un_inconnu_ne_revele_rien(): void
    {
        $this->post(Localisation::url('candidat.code', [], 'fr'), ['email' => 'personne@example.test'])
            ->assertRedirect()
            ->assertSessionHas('code_envoye', 'personne@example.test');

        Mail::assertNothingSent();
    }

    public function test_un_nouveau_lien_remplace_l_ancien(): void
    {
        $this->postuler($this->offre());
        $liens = [];
        Mail::assertSent(LienDossierCandidat::class, function ($m) use (&$liens) {
            $liens[] = $m->url;

            return true;
        });

        $this->flushSession();
        $this->post(Localisation::url('candidat.lien', [], 'fr'), ['email' => 'alex@example.test'])->assertRedirect();
        Mail::assertSent(LienDossierCandidat::class, function ($m) use (&$liens) {
            if (! in_array($m->url, $liens, true)) {
                $liens[] = $m->url;
            }

            return true;
        });

        $this->assertCount(2, $liens);
        $chemin = fn (string $url) => parse_url($url, PHP_URL_PATH);

        $this->get($chemin($liens[0]))->assertRedirect()->assertSessionHas('lien_invalide', true);
        $this->get($chemin($liens[1]))->assertRedirect()->assertCookie(config('site.candidat.cookie'));
    }

    public function test_un_candidat_passe_un_test_et_son_score_est_recalcule(): void
    {
        $test = $this->creerTest();
        $offre = $this->offre();
        $offre->tests()->sync([$test->id => ['ordre' => 0]]);

        $reponse = $this->postuler($offre);
        $candidature = Candidature::firstOrFail();
        $this->connecteAvec($reponse)->withCredentials();

        $this->post(Localisation::url('candidat.test.commencer', ['candidature' => $candidature->id, 'test' => $test->id], 'fr'), ['langue' => 'fr'])->assertRedirect();
        $tentative = TentativeTest::firstOrFail();

        foreach ($tentative->questions as $item) {
            $question = $test->questionsDisponibles()->find($item['id']);
            $position = array_search($question->bonne_reponse, $item['ordre'], true);

            $r = $this->postJson(Localisation::url('candidat.tentative.reponse', ['tentative' => $tentative->id], 'fr'), ['question' => $item['id'], 'position' => $position]);
            $r->assertOk()
                ->assertJson(['ok' => true]);
        }

        $this->post(Localisation::url('candidat.tentative.rendre', ['tentative' => $tentative->id], 'fr'))->assertRedirect();

        $tentative->refresh();
        $this->assertSame(100, $tentative->pourcentage);
        $this->assertSame(2, $tentative->bonnes);

        $this->post(Localisation::url('candidat.test.commencer', ['candidature' => $candidature->id, 'test' => $test->id], 'fr'), ['langue' => 'fr'])
            ->assertSessionHasErrors('test');

        $this->postJson(Localisation::url('candidat.tentative.reponse', ['tentative' => $tentative->id], 'fr'), ['question' => $tentative->questions[0]['id'], 'position' => 0])
            ->assertStatus(409);

        $this->assertGreaterThanOrEqual(70, $candidature->refresh()->score);
    }

    public function test_un_candidat_ne_voit_pas_la_candidature_d_un_autre(): void
    {
        $offre = $this->offre();
        $this->postuler($offre, ['email' => 'autre@example.test']);
        $candidature = Candidature::firstOrFail();
        $this->flushSession();

        $reponse = $this->postuler($this->offre(['slug' => 'autre']));

        $this->connecteAvec($reponse)
            ->get(Localisation::url('candidat.candidature', ['candidature' => $candidature->id], 'fr'))
            ->assertNotFound();
    }

    public function test_le_recruteur_examine_et_decide_mais_ne_gere_pas_les_offres(): void
    {
        $this->postuler($this->offre());
        $candidature = Candidature::firstOrFail();
        $recruteur = $this->recruteur();

        $this->actingAs($recruteur)->get(url('admin/recrutement/candidatures'))->assertOk();
        $this->get(url("admin/recrutement/candidatures/{$candidature->id}"))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('droits.examiner', true)->where('droits.supprimer', false));
        $this->get(url('admin/recrutement/offres'))->assertForbidden();
        $this->get(url('admin/projets'))->assertForbidden();
        $this->delete(url("admin/recrutement/candidatures/{$candidature->id}"))->assertForbidden();

        $this->post(url("admin/recrutement/candidatures/{$candidature->id}/messages"), ['contenu' => 'As-tu des questions ?'])->assertRedirect();
        Mail::assertSent(NouveauMessageCandidat::class);

        $this->put(url("admin/recrutement/candidatures/{$candidature->id}"), ['statut' => 'acceptee', 'mot' => 'Bienvenue !'])->assertRedirect();

        $candidature->refresh();
        $this->assertSame(StatutCandidature::Acceptee, $candidature->statut);
        $this->assertNotNull($candidature->cloturee_le);
        $this->assertSame($recruteur->id, $candidature->examinee_par);
        Mail::assertSent(DecisionCandidature::class, fn ($m) => $m->mot === 'Bienvenue !');
    }

    public function test_une_offre_remuneree_ne_s_ouvre_pas_sans_employeur(): void
    {
        $admin = $this->recruteur('admin');

        $donnees = [
            'slug' => 'developpeur',
            'mode' => 'continue',
            'statut' => 'ouverte',
            'type' => 'cdi',
            'teletravail' => 'hybride',
            'temps' => 'plein',
            'langues' => ['fr'],
            'contenu' => ['fr' => ['titre' => 'Développeur', 'resume' => 'Laravel et Vue.', 'description' => 'Tu développes nos projets.']],
            'tests' => [],
        ];

        $this->actingAs($admin)->post(url('admin/recrutement/offres'), $donnees)->assertSessionHasErrors('employeur');
        $this->post(url('admin/recrutement/offres'), [...$donnees, 'employeur' => 'Crapanzano Martin'])->assertSessionHasNoErrors();
        $this->assertSame(1, Offre::count());
    }

    public function test_les_dates_d_une_offre_sont_en_heure_belge(): void
    {
        $this->travelTo('2026-12-17 22:17:00');
        $admin = $this->recruteur('admin');
        $offre = $this->offre();

        $this->actingAs($admin)->put(url("admin/recrutement/offres/{$offre->id}"), [
            'slug' => 'moderateur',
            'mode' => 'session',
            'statut' => 'ouverte',
            'type' => 'benevolat',
            'teletravail' => 'distance',
            'temps' => 'flexible',
            'langues' => ['fr'],
            'contenu' => $offre->contenu,
            'tests' => [],
            'ouvre_le' => '2026-12-17T23:18',
            'ferme_le' => '2027-07-01T12:00',
        ])->assertSessionHasNoErrors();

        $offre->refresh();
        $this->assertSame('2026-12-17 22:18:00', $offre->ouvre_le->format('Y-m-d H:i:s'));
        $this->assertSame('2027-07-01 10:00:00', $offre->ferme_le->format('Y-m-d H:i:s'));
        $this->assertSame('bientot', $offre->blocage());
        $this->get(url("admin/recrutement/offres/{$offre->id}/edit"))->assertInertia(fn (Assert $page) => $page
            ->where('offre.ouvre_le', '2026-12-17T23:18')
            ->where('offre.ferme_le', '2027-07-01T12:00')
            ->whereNot('offre.programmee_le', null));

        $this->travelTo('2026-12-17 22:19:00');
        $this->assertNull($offre->blocage());
        $this->assertNull($offre->programmeeLe());
    }

    public function test_une_offre_a_venir_est_visible_mais_refuse_les_candidatures(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $offre = $this->offre(['ouvre_le' => '2026-12-20 09:00:00']);
        $url = Localisation::url('recrutement.offre', ['slug' => $offre->slug], 'fr');
        $envoi = ['nom' => 'Alex Test', 'email' => 'alex@example.test', 'consentement' => true];

        $this->get(Localisation::url('recrutement.index', [], 'fr'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('offres', 1)
            ->where('offres.0.blocage', 'bientot')
            ->where('offres_ouvertes', 1));
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('offre.blocage', 'bientot'));
        $this->post($url, $envoi)->assertSessionHasErrors(['offre' => 'Les candidatures ouvrent le 20 décembre 2026 10:00.']);
        $this->assertSame(0, Candidature::count());

        $this->travelTo('2026-12-20 09:00:01');
        $this->post($url, $envoi)->assertSessionHasNoErrors();
        $this->assertSame(1, Candidature::count());
    }

    public function test_un_formulaire_ferme_a_l_heure_belge(): void
    {
        $formulaire = $this->formulaire(['reglages' => ['ferme_le' => '2026-12-17T23:00']]);

        $this->travelTo('2026-12-17 21:59:00');
        $this->assertNull($formulaire->blocage());
        $this->travelTo('2026-12-17 22:01:00');
        $this->assertSame('ferme', $formulaire->blocage());
    }

    public function test_le_candidat_peut_supprimer_son_dossier(): void
    {
        $reponse = $this->postuler($this->offre(['formulaire_id' => $this->formulaire(['public' => false])->id]));

        $this->connecteAvec($reponse)->delete(Localisation::url('candidat.supprimer', [], 'fr'))->assertRedirect();

        $this->assertSame(0, Candidat::count());
        $this->assertSame(0, Candidature::count());
        $this->assertSame(0, ReponseFormulaire::count());
    }

    public function test_la_purge_efface_les_donnees_apres_six_mois(): void
    {
        $formulaire = $this->formulaire();
        $this->postuler($this->offre());
        Candidature::query()->update(['statut' => 'refusee', 'cloturee_le' => now()->subMonths(7)]);
        Candidat::query()->update(['created_at' => now()->subMonths(8)]);
        $formulaire->reponses()->create(['langue' => 'fr', 'donnees' => ['pourquoi' => 'Vieux']])->forceFill(['created_at' => now()->subMonths(7)])->save();
        $formulaire->reponses()->create(['langue' => 'fr', 'donnees' => ['pourquoi' => 'Récent']]);

        $this->artisan('recrutement:purger')->assertSuccessful();

        $this->assertSame(0, Candidature::count());
        $this->assertSame(0, Candidat::count());
        $this->assertSame(['Récent'], ReponseFormulaire::pluck('donnees')->pluck('pourquoi')->all());
    }
}
