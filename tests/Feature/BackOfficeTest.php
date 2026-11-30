<?php

namespace Tests\Feature;

use App\Enums\Statut;
use App\Jobs\GenererImagesPartage;
use App\Models\Projet;
use App\Models\User;
use App\Services\Traducteur;
use App\Support\Apercu;
use Database\Seeders\ProjetsSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesSeeder::class, ProjetsSeeder::class]);
        Queue::fake();
    }

    protected function utilisateur(?string $role): User
    {
        $user = User::factory()->create();

        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    protected function projetPublie(): Projet
    {
        $projet = Projet::firstWhere('nom', 'JobBridge');
        $projet->update(['statut' => Statut::Publie, 'publie_le' => now()->subDay()]);

        return $projet;
    }

    protected function donnees(array $surcharge = []): array
    {
        $vide = ['nl' => '', 'de' => '', 'en' => ''];

        return array_replace_recursive([
            'nom' => 'Nouveau projet',
            'client' => '',
            'categorie' => 'pro',
            'secteur' => 'numerique',
            'avancement' => 2,
            'technologies' => ['Laravel', 'Vue'],
            'annee_debut' => 2024,
            'annee_fin' => '',
            'lien' => 'https://exemple.be',
            'mis_en_avant' => false,
            'ordre' => 5,
            'notes_internes' => '',
            'accroche' => ['fr' => 'Une accroche.', ...$vide],
            'description' => ['fr' => "Premier paragraphe.\n\nDeuxième.", ...$vide],
            'role' => ['fr' => 'Développement', ...$vide],
            'slug' => ['fr' => '', ...$vide],
        ], $surcharge);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->post('/admin/apercu')->assertRedirect('/login');
    }

    public function test_un_compte_sans_role_n_a_pas_acces(): void
    {
        $this->actingAs($this->utilisateur(null))->get('/admin')->assertForbidden();
        $this->post('/admin/apercu')->assertForbidden();
    }

    public function test_l_admin_ouvre_chaque_page(): void
    {
        $this->actingAs($this->utilisateur('admin'));

        $this->get('/admin')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('admin/TableauDeBord')
            ->where('stats.brouillons', 3)
            ->where('stats.a_traduire', 0));

        $this->get('/admin/projets?q=jobb')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('admin/projets/Index')
            ->has('projets.data', 1));

        $this->get('/admin/projets/create')->assertOk();
        $this->get('/admin/projets/'.Projet::first()->id.'/edit')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('admin/projets/Formulaire')
            ->has('projet.notes_internes')
            ->where('droits.publier', true));
        $this->get('/admin/utilisateurs')->assertOk();
    }

    public function test_un_redacteur_cree_un_brouillon_mais_ne_publie_pas(): void
    {
        $redacteur = $this->utilisateur('redacteur');

        $this->actingAs($redacteur)->post('/admin/projets', $this->donnees())->assertSessionHasNoErrors();

        $projet = Projet::firstWhere('nom', 'Nouveau projet');
        $this->assertSame(Statut::Brouillon, $projet->statut);
        $this->assertSame($redacteur->id, $projet->auteur_id);
        $this->assertSame(['Laravel', 'Vue'], $projet->technologies);
        $this->assertSame('nouveau-projet', $projet->getTranslation('slug', 'nl'), 'Les slugs manquants sont générés.');

        $this->post("/admin/projets/{$projet->id}/publier")->assertForbidden();
        $this->delete("/admin/projets/{$projet->id}")->assertForbidden();
    }

    public function test_deux_projets_du_meme_nom_ont_des_slugs_differents(): void
    {
        $this->actingAs($this->utilisateur('admin'));
        $this->post('/admin/projets', $this->donnees());
        $this->post('/admin/projets', $this->donnees());

        $this->assertSame(
            ['nouveau-projet', 'nouveau-projet-2'],
            Projet::where('nom', 'Nouveau projet')->orderBy('id')->get()->map->getTranslation('slug', 'fr')->all(),
        );
    }

    public function test_les_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->utilisateur('admin'));

        foreach ([
            'lien' => ['lien' => 'javascript:alert(1)'],
            'annee_fin' => ['annee_debut' => 2025, 'annee_fin' => 2020],
            'avancement' => ['avancement' => 4],
            'secteur' => ['secteur' => 'inconnu'],
            'slug.fr' => ['slug' => ['fr' => 'jobbridge']],
        ] as $champ => $surcharge) {
            $this->post('/admin/projets', $this->donnees($surcharge))->assertSessionHasErrors($champ);
        }

        $this->assertSame(3, Projet::count());
    }

    public function test_l_admin_change_l_etat_d_un_projet(): void
    {
        $projet = Projet::firstWhere('nom', 'Axlon');
        $url = route('admin.projets.update', $projet);
        $this->actingAs($this->utilisateur('admin'));

        $this->put($url, $this->donnees(['etat' => 'inconnu']))->assertSessionHasErrors('etat');
        $this->put($url, $this->donnees(['etat' => 'stand_by']))->assertSessionHasNoErrors();

        $this->assertSame('stand_by', $projet->fresh()->etat->value);
    }

    public function test_un_redacteur_ne_modifie_pas_un_projet_publie(): void
    {
        $projet = $this->projetPublie();

        $this->actingAs($this->utilisateur('redacteur'))
            ->put("/admin/projets/{$projet->id}", $this->donnees(['avancement' => 0]))
            ->assertForbidden();
    }

    public function test_la_publication_exige_les_quatre_langues(): void
    {
        $this->actingAs($this->utilisateur('admin'));
        $this->post('/admin/projets', $this->donnees());
        $projet = Projet::firstWhere('nom', 'Nouveau projet');

        $this->post("/admin/projets/{$projet->id}/publier")->assertSessionHasErrors('publication');
        $this->assertSame(Statut::Brouillon, $projet->fresh()->statut);
        Queue::assertNothingPushed();

        $textes = ['nl' => 'Tekst.', 'de' => 'Text.', 'en' => 'Text.'];
        $complet = $this->donnees(['accroche' => $textes, 'description' => $textes]);
        $this->put("/admin/projets/{$projet->id}", $complet)->assertSessionHasNoErrors();
        $this->post("/admin/projets/{$projet->id}/publier")->assertSessionHasNoErrors();

        $this->assertTrue($projet->fresh()->estPublie());
        Queue::assertPushed(GenererImagesPartage::class);

        $this->put("/admin/projets/{$projet->id}", $this->donnees())->assertSessionHasErrors('publication');
        $this->assertSame('Tekst.', $projet->fresh()->getTranslation('accroche', 'nl'));
    }

    public function test_un_traducteur_ne_modifie_que_nl_de_en(): void
    {
        $projet = $this->projetPublie();
        $francais = $projet->getTranslation('accroche', 'fr');
        $textes = ['fr' => 'Piraté', 'nl' => 'Nieuwe tekst', 'de' => 'Neuer Text', 'en' => 'New text'];

        $this->actingAs($this->utilisateur('traducteur'))
            ->put("/admin/projets/{$projet->id}", $this->donnees([
                'nom' => 'Piraté',
                'avancement' => 3,
                'accroche' => $textes,
                'description' => $textes,
            ]))
            ->assertSessionHasNoErrors();

        $projet->refresh();
        $this->assertSame('JobBridge', $projet->nom);
        $this->assertSame(1, $projet->avancement);
        $this->assertSame($francais, $projet->getTranslation('accroche', 'fr'));
        $this->assertSame('Nieuwe tekst', $projet->getTranslation('accroche', 'nl'));
    }

    public function test_les_images_sont_compressees_et_rattachees_au_bon_projet(): void
    {
        Storage::fake('public');
        [$projet, $autre] = Projet::take(2)->get();

        $this->actingAs($this->utilisateur('admin'))
            ->post("/admin/projets/{$projet->id}/photos", ['photos' => [UploadedFile::fake()->image('capture.jpg', 4000, 3000)]])
            ->assertSessionHasNoErrors();

        $photo = $projet->photos()->sole();
        $this->assertStringEndsWith('.webp', $photo->chemin);
        $this->assertSame([2000, 1500], [$photo->largeur, $photo->hauteur]);
        Storage::disk('public')->assertExists($photo->chemin);

        $this->delete("/admin/projets/{$autre->id}/photos/{$photo->id}")->assertNotFound();

        $this->delete("/admin/projets/{$projet->id}")->assertRedirect('/admin/projets');
        Storage::disk('public')->assertMissing($photo->chemin);
    }

    public function test_l_apercu_s_active_et_se_quitte(): void
    {
        $projet = Projet::firstWhere('nom', 'JobBridge');
        $this->actingAs($this->utilisateur('traducteur'));

        $this->post("/admin/apercu/{$projet->id}")
            ->assertRedirect('/fr/projets/jobbridge')
            ->assertSessionHas(Apercu::CLE_SESSION, true);
        $this->get('/fr/projets/jobbridge')->assertOk();

        $this->delete('/admin/apercu')->assertRedirect('/admin')->assertSessionMissing(Apercu::CLE_SESSION);
        $this->get('/fr/projets/jobbridge')->assertNotFound();
    }

    public function test_la_traduction_renvoie_les_propositions(): void
    {
        $this->mock(Traducteur::class)->shouldReceive('traduire')->once()->andReturn([
            'nl' => ['accroche' => 'Goed', 'description' => 'Tekst', 'role' => ''],
        ]);

        $this->actingAs($this->utilisateur('traducteur'))
            ->postJson('/admin/traduire', ['accroche' => 'Bien', 'description' => 'Texte'])
            ->assertOk()
            ->assertJsonPath('traductions.nl.accroche', 'Goed');
    }

    public function test_la_commande_cree_un_admin_avec_le_mot_de_passe_choisi(): void
    {
        Password::defaults(fn () => Password::min(12)->mixedCase()->letters()->numbers()->symbols());
        $valide = 'Un-mot-de-passe-long-1';

        $this->artisan('admin:creer')
            ->expectsQuestion('Nom', 'Nouvel admin ')
            ->expectsQuestion('Adresse e-mail', 'adresse-incorrecte')
            ->expectsQuestion('Adresse e-mail', "nouvel-admin\x1b@example.com ")
            ->expectsQuestion('Mot de passe', 'MotDePasseSansSymbole1')
            ->expectsOutputToContain('au moins un symbole')
            ->expectsQuestion('Mot de passe', "{$valide}\x1b")
            ->expectsOutputToContain('caractère invisible')
            ->expectsQuestion('Mot de passe', $valide)
            ->expectsQuestion('Confirme le mot de passe', 'Autre-chose-2')
            ->expectsQuestion('Mot de passe', $valide)
            ->expectsQuestion('Confirme le mot de passe', $valide)
            ->assertSuccessful();

        $admin = User::firstWhere('email', 'nouvel-admin@example.com');

        $this->assertSame('Nouvel admin', $admin->name);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertNotSame($valide, $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check($valide, $admin->password));

        $refus = $this->artisan('admin:creer')->expectsQuestion('Nom', 'Double');

        foreach (range(1, 5) as $_) {
            $refus->expectsQuestion('Adresse e-mail', 'nouvel-admin@example.com');
        }

        $refus->assertFailed()->run();

        $this->assertSame(1, User::where('email', 'nouvel-admin@example.com')->count());
    }

    public function test_seul_l_admin_gere_les_utilisateurs(): void
    {
        $this->actingAs($this->utilisateur('redacteur'))->get('/admin/utilisateurs')->assertForbidden();
    }

    public function test_les_anciens_droits_disparaissent_sans_toucher_aux_comptes(): void
    {
        $admin = $this->utilisateur('admin');
        Permission::create(['name' => 'avis.publier', 'guard_name' => 'web']);

        $this->seed(RolesSeeder::class);

        $this->assertDatabaseMissing('permissions', ['name' => 'avis.publier']);
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }
}
