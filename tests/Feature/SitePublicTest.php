<?php

namespace Tests\Feature;

use App\Enums\Statut;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Projet;
use App\Models\User;
use App\Support\Apercu;
use Database\Seeders\ProjetsSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SitePublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesSeeder::class, ProjetsSeeder::class]);
    }

    protected function publier(string ...$noms): void
    {
        Projet::whereIn('nom', $noms)->get()->each->update([
            'statut' => Statut::Publie,
            'publie_le' => now()->subDay(),
        ]);
    }

    public function test_la_racine_redirige_vers_le_francais(): void
    {
        $this->get('/')->assertRedirect('/fr');
    }

    public function test_les_fiches_de_depart_sont_en_brouillon_et_completes_dans_les_4_langues(): void
    {
        $this->assertSame(3, Projet::count());
        $this->assertSame(0, Projet::publies()->count());
        Projet::all()->each(fn (Projet $p) => $this->assertSame([], $p->languesIncompletes(), $p->nom));
    }

    public function test_le_seeder_n_ecrase_pas_une_fiche_modifiee(): void
    {
        Projet::firstWhere('nom', 'JobBridge')->update(['avancement' => 3]);

        $this->seed(ProjetsSeeder::class);

        $this->assertSame(3, Projet::count());
        $this->assertSame(3, Projet::firstWhere('nom', 'JobBridge')->avancement);
    }

    public function test_l_etat_d_un_projet_est_affiche(): void
    {
        $this->publier('JobBridge', 'Eurolia', 'Axlon');
        Projet::firstWhere('nom', 'JobBridge')->update(['etat' => 'abandonne']);
        Projet::firstWhere('nom', 'Eurolia')->update(['etat' => 'stand_by']);

        foreach (['jobbridge' => 'abandonne', 'eurolia' => 'stand_by', 'axlon' => 'actif'] as $slug => $etat) {
            $this->get("/fr/projets/{$slug}")->assertOk()->assertInertia(fn (Assert $p) => $p->where('projet.etat', $etat));
        }
    }

    public function test_aucun_brouillon_n_est_visible_du_public(): void
    {
        $this->get('/fr')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('une', null)
            ->has('bandeau', 0)
            ->where('chiffres.projets', 0)
            ->where('apercu', false));

        $this->get('/fr/projets')->assertInertia(fn (Assert $p) => $p->has('projets', 0)->has('secteurs', 0));
        $this->get('/fr/projets/jobbridge')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('jobbridge');
    }

    public function test_une_publication_programmee_reste_cachee(): void
    {
        Projet::firstWhere('nom', 'Eurolia')->update(['statut' => Statut::Publie, 'publie_le' => now()->addDay()]);

        $this->get('/fr/projets/eurolia')->assertNotFound();
    }

    public function test_chaque_page_repond_dans_les_quatre_langues(): void
    {
        $this->publier('JobBridge', 'Eurolia');

        foreach (['fr', 'nl', 'de', 'en'] as $locale) {
            foreach ([
                ['accueil', [], 'site/Accueil'],
                ['projets.index', [], 'site/Projets'],
                ['projets.show', ['slug' => 'jobbridge'], 'site/Projet'],
                ['avancement', [], 'site/Avancement'],
                ['holding', [], 'site/Holding'],
                ['charte', [], 'site/Charte'],
            ] as [$nom, $parametres, $composant]) {
                $this->get(route("{$locale}.{$nom}", $parametres))
                    ->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component($composant)
                        ->where('locale', $locale)
                        ->has('avancement.niveaux', 4)
                        ->has("alternates.{$locale}"));
            }
        }
    }

    public function test_la_charte_propose_des_logos_marques_et_identiques(): void
    {
        $cles = array_keys(Arr::dot(trans('charte', [], 'fr')));

        foreach (['nl', 'de', 'en'] as $locale) {
            $this->assertSame($cles, array_keys(Arr::dot(trans('charte', [], $locale))), $locale);
        }

        $this->get('/fr/charte-graphique')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->has('logos', 9)
            ->has('couleurs', 4));
        $this->get('/sitemap.xml')->assertSee('/nl/huisstijl', false);

        $kit = public_path(config('charte.dossier'));
        $this->assertFileExists($kit.'/'.config('charte.archive'));

        foreach (config('charte.logos') as $logo) {
            $nom = $logo['fichier'];
            $svg = file_get_contents("{$kit}/{$nom}.svg");

            $this->assertStringContainsString('<dc:rights>Logos Crapanzano Martin.', $svg);
            $this->assertNotFalse(simplexml_load_string($svg));
            $this->assertSame(
                file_get_contents(public_path("brand/{$nom}.svg")),
                preg_replace('~\n<metadata>.*?</metadata>~s', '', $svg),
            );

            $png = file_get_contents("{$kit}/{$nom}.png");
            $original = file_get_contents(public_path("brand/{$nom}.png"));

            $this->assertStringContainsString('Logos Crapanzano Martin. Utilisation soumise à conditions.', $png);
            $this->assertStringEndsWith(substr($original, 33), $png);
            $this->assertNotFalse(imagecreatefromstring($png));
        }
    }

    public function test_les_donnees_inertia_et_les_pages_privees_ne_sont_pas_enregistrees(): void
    {
        $this->assertStringNotContainsString('no-store', $this->get('/fr')->headers->get('Cache-Control'));

        $version = app(HandleInertiaRequests::class)->version(request());
        $entetes = ['X-Inertia' => 'true', 'X-Inertia-Version' => $version];

        $this->get('/fr/holding', $entetes)
            ->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get('/fr/holding', ['X-Inertia' => 'true', 'X-Inertia-Version' => 'ancienne'])
            ->assertStatus(409)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->flushHeaders();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        foreach (['/admin/projets', '/fr'] as $url) {
            $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        }

        $this->post('/logout')->assertRedirect()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_les_filtres_de_la_liste(): void
    {
        $this->publier('JobBridge', 'Eurolia', 'Axlon');
        Projet::firstWhere('nom', 'Axlon')->update(['avancement' => 0]);

        foreach ([
            '' => 3,
            '?categorie=pro' => 1,
            '?categorie=perso&secteur=jeu_video' => 2,
            '?avancement=0' => 1,
            '?secteur=citoyen' => 0,
            '?categorie=xxx&secteur=yyy&avancement=42' => 3,
            '?categorie[]=pro&secteur[]=a&avancement[]=1' => 3,
        ] as $requete => $attendu) {
            $this->get("/fr/projets{$requete}")
                ->assertOk()
                ->assertInertia(fn (Assert $p) => $p->has('projets', $attendu));
        }
    }

    public function test_les_notes_internes_ne_sortent_jamais_du_back_office(): void
    {
        $this->publier('JobBridge', 'Eurolia');
        Projet::query()->update(['notes_internes' => 'SECRET-INTERNE']);

        foreach (['/fr', '/fr/projets', '/fr/projets/jobbridge', '/fr/avancement'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('SECRET-INTERNE');
        }
    }

    public function test_un_slug_d_une_autre_langue_redirige_vers_le_bon(): void
    {
        $this->publier('JobBridge');
        Projet::firstWhere('nom', 'JobBridge')
            ->setTranslation('slug', 'nl', 'jobbridge-werk')
            ->save();

        $this->get('/nl/projecten/jobbridge')
            ->assertStatus(301)
            ->assertRedirect(route('nl.projets.show', ['slug' => 'jobbridge-werk']));
    }

    public function test_seo_hreflang_et_donnees_structurees(): void
    {
        $this->publier('JobBridge');

        $this->get('/fr/projets/jobbridge')
            ->assertSee('<link rel="alternate" hreflang="nl"', false)
            ->assertSee('<link rel="alternate" hreflang="x-default"', false)
            ->assertSee('"@type":"CreativeWork"', false)
            ->assertDontSee('"@type":"Organization"', false);
    }

    public function test_le_sitemap_suit_l_adresse_du_site(): void
    {
        $this->publier('JobBridge');

        $this->get('http://un.test/sitemap.xml')->assertSee('http://un.test/nl/projecten/jobbridge', false);
        $this->get('http://deux.test/sitemap.xml')
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('http://deux.test/de/projekte/jobbridge', false)
            ->assertDontSee('un.test');
    }

    public function test_l_apercu_exige_un_compte_avec_le_droit_de_voir(): void
    {
        $session = [Apercu::CLE_SESSION => true];

        $this->withSession($session)->get('/fr/projets/jobbridge')->assertNotFound();
        $this->actingAs(User::factory()->create())->withSession($session)->get('/fr/projets/jobbridge')->assertNotFound();

        $redacteur = User::factory()->create();
        $redacteur->assignRole('redacteur');

        $this->actingAs($redacteur)->withSession($session)->get('/fr/projets/jobbridge')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('apercu', true)
                ->where('projet.brouillon', true)
                ->missing('projet.notes_internes'));

        $this->get('/sitemap.xml')->assertDontSee('jobbridge');
    }
}
