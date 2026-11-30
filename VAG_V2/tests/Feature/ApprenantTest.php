<?php

namespace Tests\Feature;

use App\Models\Apprenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class ApprenantTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    private function donnees(array $surcharge = []): array
    {
        $parcours = $this->creerParcours();

        return array_merge([
            'nom' => 'kouassi', 'prenoms' => 'jean marc', 'telephone' => '+2250700000000', 'email' => 'JM@Test.ci',
            'parcours' => [$parcours->id_parcours], 'acompte' => 100000, 'mode_paiement' => 'espece',
        ], $surcharge);
    }

    public function test_les_pages_apprenant_s_affichent(): void
    {
        $this->get(route('apprenant.index'))->assertOk();
        $this->get(route('apprenant.create'))->assertOk();

        $inscription = $this->inscrire([$this->creerParcours()], 1000);
        $this->get(route('apprenant.index'))->assertOk()->assertSee('Cuisine N1');
        $this->get(route('apprenant.edit', $inscription->apprenant))->assertOk();
        $this->get(route('apprenant.inscription.create', $inscription->apprenant))->assertOk();
    }

    public function test_creation_sans_fichier_normalise_l_identite_et_genere_le_matricule(): void
    {
        $this->post(route('apprenant.store'), $this->donnees())->assertRedirect(route('apprenant.index'));

        $apprenant = Apprenant::firstOrFail();
        $this->assertSame('KOUASSI', $apprenant->nom);
        $this->assertSame('Jean Marc', $apprenant->prenoms);
        $this->assertSame('jm@test.ci', $apprenant->email);
        $this->assertMatchesRegularExpression('/^VAG-\d{2}-\d{5}$/', $apprenant->matricule);
        $this->assertNotNull($apprenant->inscriptionActive);
    }

    public function test_les_champs_supprimes_sont_ignores(): void
    {
        $this->post(route('apprenant.store'), $this->donnees(['sexe' => 'Masculin', 'nationalite' => 'x', 'vacation_id' => 'abc']))
            ->assertRedirect(route('apprenant.index'));

        $this->assertArrayNotHasKey('sexe', Apprenant::firstOrFail()->getAttributes());
    }

    public function test_parcours_et_acompte_sont_obligatoires(): void
    {
        $this->post(route('apprenant.store'), $this->donnees(['parcours' => [], 'acompte' => null]))
            ->assertSessionHasErrors(['parcours', 'acompte']);
        $this->assertDatabaseCount('apprenants', 0);
    }

    public function test_fichiers_stockes_sur_un_disque_prive_et_servis_par_lien_signe(): void
    {
        Storage::fake('local');

        $this->post(route('apprenant.store'), $this->donnees([
            'photo' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
            'extrait_naissance' => UploadedFile::fake()->create('extrait.pdf', 200, 'application/pdf'),
            'carte_identite' => UploadedFile::fake()->create('cni.png', 100, 'image/png'),
        ]))->assertRedirect(route('apprenant.index'));

        $apprenant = Apprenant::firstOrFail();
        foreach (Apprenant::FICHIERS as $champ) {
            $this->assertNotNull($apprenant->{$champ});
            Storage::disk('local')->assertExists($apprenant->{$champ});
            $this->assertStringStartsWith("apprenants/{$apprenant->id_apprenant}/", $apprenant->{$champ});
        }

        // Sans signature : refusé. Avec le lien signé généré par l'application : servi.
        $this->get(route('apprenant.fichier', ['apprenant' => $apprenant->id_apprenant, 'champ' => 'photo']))->assertForbidden();
        $this->get($apprenant->urlFichier('photo'))->assertOk();

        // Téléchargement de l'extrait et de la carte d'identité (lien signé distinct, en pièce jointe).
        foreach (['extrait_naissance', 'carte_identite'] as $champ) {
            $this->get($apprenant->urlFichier($champ, 60, true))->assertOk()->assertDownload();
        }

        // Un lien d'affichage ne peut pas être converti en téléchargement : la signature ne correspondrait plus.
        $this->get($apprenant->urlFichier('photo') . '&telecharger=1')->assertForbidden();
    }

    public function test_la_liste_affiche_la_photo_et_les_liens_de_telechargement(): void
    {
        Storage::fake('local');

        $this->post(route('apprenant.store'), $this->donnees([
            'photo' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
            'extrait_naissance' => UploadedFile::fake()->create('extrait.pdf', 200, 'application/pdf'),
            'carte_identite' => UploadedFile::fake()->create('cni.png', 100, 'image/png'),
        ]));

        $this->get(route('apprenant.index'))
            ->assertOk()
            ->assertSee('<img', false)
            ->assertSee('fichiers/photo', false)
            ->assertSee('fichiers/extrait_naissance', false)
            ->assertSee('fichiers/carte_identite', false)
            ->assertSee('telecharger=1', false);
    }

    public function test_sans_documents_la_liste_indique_qu_ils_manquent(): void
    {
        $this->inscrire([$this->creerParcours()], 1000);

        $this->get(route('apprenant.index'))
            ->assertOk()
            ->assertDontSee('telecharger=1', false)
            ->assertSee('manquant');
    }

    public function test_remplacer_un_fichier_supprime_l_ancien(): void
    {
        Storage::fake('local');

        $this->post(route('apprenant.store'), $this->donnees(['photo' => UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg')]));
        $apprenant = Apprenant::firstOrFail();
        $ancien = $apprenant->photo;

        $this->put(route('apprenant.update', $apprenant), [
            'nom' => 'Kouassi', 'prenoms' => 'Jean Marc', 'telephone' => '0700000000', 'email' => 'jm@test.ci',
            'photo' => UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
        ])->assertRedirect(route('apprenant.index'));

        $apprenant->refresh();
        $this->assertNotSame($ancien, $apprenant->photo);
        Storage::disk('local')->assertMissing($ancien);
        Storage::disk('local')->assertExists($apprenant->photo);
    }

    public function test_un_fichier_de_mauvais_type_est_refuse(): void
    {
        Storage::fake('local');

        $this->post(route('apprenant.store'), $this->donnees(['photo' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')]))
            ->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('apprenants', 0);
    }

    public function test_ajouter_des_parcours_puis_archiver_via_http(): void
    {
        $n1 = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $inscription = $this->inscrire([$n1], 1000);
        $apprenant = $inscription->apprenant;
        $n2 = $this->creerParcours($n1->module, 'Cuisine N2', 225000, 1);

        $this->post(route('apprenant.inscription.store', $apprenant), ['parcours' => [$n2->id_parcours]])
            ->assertRedirect(route('versement.index', $inscription));
        $this->assertSame(480000, $inscription->fresh()->montant_total);

        $this->put(route('apprenant.archived', $apprenant))->assertRedirect(route('apprenant.index'));
        $this->assertNull($apprenant->fresh()->inscriptionActive);
    }
}
