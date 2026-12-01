<?php

namespace Tests\Feature;

use App\Enum\ModePaiement;
use App\Models\Inscription;
use App\Notifications\RappelPaiement;
use App\Service\InscriptionService;
use App\Service\VersementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class VersementTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    private function service(): VersementService
    {
        return app(VersementService::class);
    }

    /** Inscription de 1000 FCFA avec un acompte de 100 (versement n°1). */
    private function inscriptionDeMille(): Inscription
    {
        return $this->inscrire([$this->creerParcours(null, 'Cuisine N1', 1000, 1)], 100);
    }

    public function test_le_reste_est_calcule_et_un_montant_superieur_est_refuse(): void
    {
        $inscription = $this->inscriptionDeMille();
        $this->assertSame(900, $inscription->reste_a_payer);

        $this->expectException(ValidationException::class);
        $this->service()->enregistrer($inscription, 901);
    }

    public function test_les_versements_sont_numerotes_et_le_4e_doit_solder(): void
    {
        $inscription = $this->inscriptionDeMille();                      // n°1 : 100, reste 900

        $this->assertSame(2, $this->service()->enregistrer($inscription, 100, ModePaiement::MOBILE_MONEY)->numero);
        $this->assertSame(3, $this->service()->enregistrer($inscription, 100)->numero);   // reste 700

        try {
            $this->service()->enregistrer($inscription, 300);              // 4e versement qui ne solde pas
            $this->fail('Le 4e versement doit solder le reste.');
        } catch (ValidationException) {
        }

        $dernier = $this->service()->enregistrer($inscription, 700);
        $this->assertSame(4, $dernier->numero);
        $this->assertTrue($dernier->solde);
        $this->assertTrue($inscription->fresh()->est_solde);
    }

    public function test_une_inscription_soldee_n_accepte_plus_de_versement(): void
    {
        $inscription = $this->inscriptionDeMille();
        $this->service()->enregistrer($inscription, 900);

        $this->expectException(ValidationException::class);
        $this->service()->enregistrer($inscription, 1);
    }

    public function test_un_nouveau_cycle_s_ouvre_apres_un_solde_puis_un_ajout_de_parcours(): void
    {
        $inscription = $this->inscriptionDeMille();
        $solde = $this->service()->enregistrer($inscription, 900);
        $this->assertTrue($solde->solde);
        $this->assertSame(1, $solde->cycle);

        $autre = $this->creerParcours($inscription->lignes->first()->parcours->module, 'Cuisine N2', 500, 1);
        app(InscriptionService::class)->ajouterParcours($inscription, [$autre->id_parcours]);

        $suivant = $this->service()->enregistrer($inscription->fresh(), 100);
        $this->assertSame(2, $suivant->cycle);
        $this->assertSame(1, $suivant->numero);   // la numérotation repart à 1
    }

    public function test_sans_solde_prealable_un_ajout_de_parcours_garde_le_meme_cycle(): void
    {
        $inscription = $this->inscriptionDeMille();                       // 100 payés, pas soldé
        $autre = $this->creerParcours($inscription->lignes->first()->parcours->module, 'Cuisine N2', 500, 1);
        app(InscriptionService::class)->ajouterParcours($inscription, [$autre->id_parcours]);

        $v = $this->service()->enregistrer($inscription->fresh(), 100);
        $this->assertSame(1, $v->cycle);
        $this->assertSame(2, $v->numero);
    }

    public function test_impayes_regle_simple_en_retard_apres_la_date_limite(): void
    {
        $inscription = $this->inscriptionDeMille();                       // parcours d'1 mois
        $parcours = $inscription->lignes->first()->parcours;

        // Sans cohorte : pas d'échéance, donc jamais en retard.
        $ligne = $this->service()->impayes()['lignes']->first();
        $this->assertNull($ligne->date_limite);
        $this->assertFalse($ligne->en_retard);
        $this->assertSame(900, $ligne->reste);

        // Dans une cohorte qui débute aujourd'hui : échéance = début + 1 mois x 30 jours = J+30.
        $cohorte = $this->creerCohorte($parcours);
        app(\App\Service\CohorteService::class)->ajouterLignes($cohorte, [$inscription->lignes->first()->id]);

        $ligne = $this->service()->impayes()['lignes']->first();
        $this->assertSame(today()->addDays(30)->toDateString(), $ligne->date_limite->toDateString());
        $this->assertFalse($ligne->en_retard);

        $this->travelTo(today()->addDays(31));

        $resultat = $this->service()->impayes(null, true);
        $this->assertCount(1, $resultat['lignes']);
        $this->assertTrue($resultat['lignes']->first()->en_retard);
        $this->assertSame(900, $resultat['resume']['reste_en_retard']);
    }

    public function test_une_inscription_soldee_n_apparait_pas_dans_les_impayes(): void
    {
        $inscription = $this->inscriptionDeMille();
        $this->service()->enregistrer($inscription, 900);

        $this->assertCount(0, $this->service()->impayes()['lignes']);
    }

    public function test_rappels_envoyes_seulement_aux_inscriptions_non_soldees(): void
    {
        Notification::fake();

        $nonSolde = $this->inscriptionDeMille();
        $solde = $this->inscriptionDeMille();
        $this->service()->enregistrer($solde, 900);

        $this->artisan('paiements:rappel')->assertSuccessful();

        Notification::assertSentTo($nonSolde->apprenant, RappelPaiement::class);
        Notification::assertNotSentTo($solde->apprenant, RappelPaiement::class);
    }

    public function test_pages_et_enregistrement_via_http(): void
    {
        $inscription = $this->inscriptionDeMille();

        $this->get(route('versement.impayes'))->assertOk();
        $this->get(route('versement.index', $inscription))->assertOk()->assertSee('Versement n°2');

        $this->post(route('versement.store', $inscription), ['montant' => 200, 'mode_paiement' => 'espece'])
            ->assertRedirect(route('versement.index', $inscription));

        $this->assertSame(300, $inscription->fresh()->total_paye);
        $this->post(route('versement.store', $inscription), ['montant' => 5000, 'mode_paiement' => 'espece'])
            ->assertSessionHasErrors('montant');
    }
}
