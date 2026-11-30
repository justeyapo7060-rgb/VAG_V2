<?php

namespace Tests\Feature;

use App\Enum\InscriptionStatut;
use App\Models\Apprenant;
use App\Models\Inscription;
use App\Service\ApprenantService;
use App\Service\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    public function test_l_inscription_regroupe_les_parcours_et_stocke_le_total(): void
    {
        $n1 = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $chef = $this->creerParcours($n1->module, 'Chef de partie', 1360000, 12);

        $inscription = $this->inscrire([$n1, $chef], 500000);

        $this->assertSame(1615000, $inscription->montant_total);     // stocké
        $this->assertSame(InscriptionStatut::PENDING, $inscription->statut);
        $this->assertCount(2, $inscription->lignes);
        $this->assertSame(500000, $inscription->total_paye);          // acompte = versement n°1
        $this->assertSame(1115000, $inscription->reste_a_payer);      // calculé
    }

    public function test_chaque_ligne_garde_son_prix_et_n_a_pas_d_echeance_avant_la_cohorte(): void
    {
        $n1 = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $chef = $this->creerParcours($n1->module, 'Chef de partie', 1360000, 12);

        $inscription = $this->inscrire([$n1, $chef], 100000);

        $ligneN1 = $inscription->lignes->firstWhere('id_parcours', $n1->id_parcours);
        $ligneChef = $inscription->lignes->firstWhere('id_parcours', $chef->id_parcours);

        $this->assertSame(255000, $ligneN1->prix);
        $this->assertSame(1360000, $ligneChef->prix);
        // L'échéance (début de cohorte + durée x 30 jours) n'est fixée qu'à l'affectation à une cohorte.
        $this->assertNull($ligneN1->date_limite_paiement);
        $this->assertNull($ligneChef->date_limite_paiement);
    }

    public function test_modifier_le_prix_d_un_parcours_ne_change_pas_les_inscriptions_existantes(): void
    {
        $parcours = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $inscription = $this->inscrire([$parcours], 1000);

        $parcours->update(['prix' => 300000]);

        $this->assertSame(255000, $inscription->fresh()->lignes->first()->prix);
        $this->assertSame(255000, $inscription->fresh()->montant_total);
    }

    public function test_acompte_obligatoire_et_inferieur_ou_egal_au_total(): void
    {
        $parcours = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $donnees = ['nom' => 'Kone', 'prenoms' => 'Awa', 'email' => 'x@test.ci', 'telephone' => '0700000000'];

        foreach ([0, 300000] as $acompte) {
            try {
                app(ApprenantService::class)->inscrire($donnees, [$parcours->id_parcours], $acompte);
                $this->fail('Une ValidationException était attendue pour un acompte de ' . $acompte);
            } catch (ValidationException) {
                // Tout est annulé : ni apprenant, ni inscription, ni versement.
                $this->assertDatabaseCount('apprenants', 0);
                $this->assertDatabaseCount('inscriptions', 0);
                $this->assertDatabaseCount('versements', 0);
            }
        }
    }

    public function test_un_apprenant_n_a_qu_une_inscription_active_a_la_fois(): void
    {
        $parcours = $this->creerParcours();
        $inscription = $this->inscrire([$parcours], 1000);

        $autre = $this->creerParcours($parcours->module, 'Cuisine N2', 225000, 1);

        $this->expectException(ValidationException::class);
        app(InscriptionService::class)->creer($inscription->apprenant, [$autre->id_parcours], 1000);
    }

    public function test_ajouter_un_parcours_recalcule_le_total(): void
    {
        $n1 = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $commis = $this->creerParcours($n1->module, 'Commis de cuisine', 640000, 3);
        $inscription = $this->inscrire([$n1], 100000);

        $inscription = app(InscriptionService::class)->ajouterParcours($inscription, [$commis->id_parcours]);

        $this->assertSame(895000, $inscription->montant_total);
        $this->assertCount(2, $inscription->lignes);
        $this->assertNull($inscription->lignes->firstWhere('id_parcours', $commis->id_parcours)->date_limite_paiement);
    }

    public function test_un_parcours_deja_suivi_et_non_termine_est_refuse(): void
    {
        $parcours = $this->creerParcours();
        $inscription = $this->inscrire([$parcours], 1000);

        $this->expectException(ValidationException::class);
        app(InscriptionService::class)->ajouterParcours($inscription, [$parcours->id_parcours]);
    }

    public function test_le_redoublement_est_permis_une_fois_le_parcours_termine(): void
    {
        $parcours = $this->creerParcours();
        $inscription = $this->inscrire([$parcours], 1000);

        // Parcours terminé : ligne et inscription passent à "completed".
        $inscription->lignes()->update(['statut' => InscriptionStatut::COMPLETED->value]);
        $inscription->update(['statut' => InscriptionStatut::COMPLETED]);

        $nouvelle = app(InscriptionService::class)->creer($inscription->apprenant, [$parcours->id_parcours], 1000);

        $this->assertNotSame($inscription->id_inscription, $nouvelle->id_inscription);
        $this->assertSame(2, Inscription::where('id_apprenant', $inscription->id_apprenant)->count()); // historique conservé
    }

    public function test_archiver_libere_l_apprenant_pour_une_nouvelle_inscription(): void
    {
        $parcours = $this->creerParcours();
        $inscription = $this->inscrire([$parcours], 1000);

        app(ApprenantService::class)->archiver($inscription->id_apprenant);

        $this->assertSame(InscriptionStatut::ARCHIVED, $inscription->fresh()->statut);
        $this->assertSame(InscriptionStatut::ARCHIVED, $inscription->fresh()->lignes->first()->statut);

        $nouvelle = app(InscriptionService::class)->creer($inscription->apprenant, [$parcours->id_parcours], 1000);
        $this->assertSame(InscriptionStatut::PENDING, $nouvelle->statut);
    }

    public function test_les_fichiers_sont_facultatifs(): void
    {
        $inscription = $this->inscrire([$this->creerParcours()], 1000);
        $apprenant = Apprenant::find($inscription->id_apprenant);

        $this->assertNull($apprenant->photo);
        $this->assertNull($apprenant->extrait_naissance);
        $this->assertNull($apprenant->carte_identite);
        $this->assertNotNull($apprenant->matricule);
    }
}
