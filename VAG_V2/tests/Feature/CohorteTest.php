<?php

namespace Tests\Feature;

use App\Enum\CohorteStatut;
use App\Enum\InscriptionStatut;
use App\Models\Cohorte;
use App\Models\InscriptionParcours;
use App\Service\CohorteService;
use App\Service\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class CohorteTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    private function service(): CohorteService
    {
        return app(CohorteService::class);
    }

    /** Crée $n inscriptions et les ajoute à la cohorte. */
    private function remplir(Cohorte $cohorte, int $n): \Illuminate\Support\Collection
    {
        $ids = $this->lignesEnAttente($cohorte->parcours, $n)->take($n);
        $this->service()->ajouterLignes($cohorte, $ids->all());

        return $ids;
    }

    // ---------- Création ----------

    public function test_une_cohorte_est_creee_en_attente_avec_son_parcours_et_sa_periode(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(10), today()->addDays(40));

        $this->assertSame(CohorteStatut::EN_ATTENTE, $cohorte->statut);
        $this->assertSame($parcours->id_parcours, $cohorte->id_parcours);
        $this->assertSame(today()->addDays(10)->toDateString(), $cohorte->date_debut->toDateString());
        $this->assertSame(today()->addDays(40)->toDateString(), $cohorte->date_fin->toDateString());
        $this->assertNull($cohorte->lancee_le);
        $this->assertSame(0, $cohorte->lignes()->count());   // aucun minimum d'inscrits à la création
        $this->assertSame('cuisine-n1-' . today()->addDays(10)->toDateString(), $cohorte->slug);
    }

    public function test_le_nom_est_unique_pour_un_meme_parcours_et_une_meme_date(): void
    {
        $parcours = $this->creerParcours();

        $a = $this->creerCohorte($parcours);
        $b = $this->creerCohorte($parcours);   // plusieurs cohortes en attente pour un même parcours

        $this->assertSame($a->slug . '-2', $b->slug);
    }

    public function test_les_dates_sont_controlees(): void
    {
        $parcours = $this->creerParcours();

        foreach ([
            [today()->subDay(), today()->addDays(30)],        // début dans le passé
            [today()->addDays(5), today()->addDays(5)],       // fin = début
            [today()->addDays(5), today()->addDays(2)],       // fin avant début
        ] as [$debut, $fin]) {
            try {
                $this->creerCohorte($parcours, $debut, $fin);
                $this->fail('Dates invalides acceptées.');
            } catch (ValidationException) {
            }
        }

        $this->assertDatabaseCount('cohortes', 0);
    }

    // ---------- Affectation des inscriptions ----------

    public function test_une_ligne_ajoutee_recoit_l_echeance_debut_cohorte_plus_duree_en_jours(): void
    {
        $parcours = $this->creerParcours(null, 'Commis de cuisine', 640000, 3);
        $cohorte = $this->creerCohorte($parcours, today()->addDays(10), today()->addDays(120));

        $ids = $this->remplir($cohorte, 1);

        $ligne = InscriptionParcours::find($ids->first());
        $this->assertSame($cohorte->id_cohorte, $ligne->id_cohorte);
        $this->assertSame(today()->addDays(10 + 90)->toDateString(), $ligne->date_limite_paiement->toDateString());
        $this->assertSame(InscriptionStatut::PENDING, $ligne->statut);   // en attente tant que la cohorte n'a pas démarré
    }

    public function test_une_inscription_d_un_autre_parcours_est_refusee(): void
    {
        $a = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $b = $this->creerParcours($a->module, 'Cuisine N2', 225000, 1);
        $cohorte = $this->creerCohorte($a);

        $autre = $this->lignesEnAttente($b, 1);

        try {
            $this->service()->ajouterLignes($cohorte, $autre->all());
            $this->fail('Une ligne d\'un autre parcours devrait être refusée.');
        } catch (ValidationException) {
            $this->assertNull(InscriptionParcours::find($autre->first())->id_cohorte);   // rien n'est écrit
        }
    }

    public function test_une_ligne_deja_en_cohorte_ne_peut_pas_etre_reaffectee(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(5));
        $ids = $this->remplir($cohorte, 2);

        $this->expectException(ValidationException::class);
        $this->service()->ajouterLignes($this->creerCohorte($parcours, today()->addDays(5)), [$ids->first()]);
    }

    public function test_les_lignes_ajoutables_sont_triees_du_plus_ancien_au_plus_recent(): void
    {
        $parcours = $this->creerParcours();
        $attendu = [];

        foreach (range(1, 4) as $i) {
            $this->travel(1)->hours();
            $this->inscrire([$parcours], 1000);
            $attendu[] = InscriptionParcours::latest('created_at')->first()->id;
        }

        $cohorte = $this->creerCohorte($parcours, today()->addDays(30));

        $this->assertSame($attendu, $this->service()->lignesAjoutables($cohorte)->pluck('id')->all());
    }

    public function test_une_cohorte_ne_depasse_pas_14_inscriptions(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(5));
        $this->remplir($cohorte, 14);

        $this->expectException(ValidationException::class);
        $this->service()->ajouterLignes($cohorte, $this->lignesEnAttente($parcours, 1)->all());
    }

    // ---------- Démarrage ----------

    public function test_elle_demarre_au_6e_inscrit_quand_la_date_de_debut_est_arrivee(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours);   // début aujourd'hui

        $ids = $this->remplir($cohorte, 5);
        $this->assertSame(CohorteStatut::EN_ATTENTE, $cohorte->fresh()->statut);   // 5 < 6 : toujours en attente

        $this->service()->ajouterLignes($cohorte, $this->lignesEnAttente($parcours, 1)->all());

        $cohorte = $cohorte->fresh();
        $this->assertSame(CohorteStatut::EN_COURS, $cohorte->statut);
        $this->assertNotNull($cohorte->lancee_le);

        $ligne = InscriptionParcours::find($ids->first());
        $this->assertSame(InscriptionStatut::PROCESSING, $ligne->statut);
        $this->assertSame(InscriptionStatut::PROCESSING, $ligne->inscription->statut);
    }

    public function test_avec_6_inscrits_elle_attend_sa_date_de_debut(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(5), today()->addDays(60));
        $this->remplir($cohorte, 6);

        $this->assertSame(CohorteStatut::EN_ATTENTE, $cohorte->fresh()->statut);   // prête, mais date de début à venir

        // La veille de la date de début : rien ne change.
        $this->travelTo(today()->addDays(4)->setTime(12, 0));
        $this->assertSame(['echecs' => 0, 'demarrees' => 0], $this->service()->actualiser());

        // À la date de début : le traitement quotidien la démarre.
        $this->travelTo(today()->addDays(1)->setTime(1, 0));
        $this->assertSame(['echecs' => 0, 'demarrees' => 1], $this->service()->actualiser());

        $cohorte = $cohorte->fresh();
        $this->assertSame(CohorteStatut::EN_COURS, $cohorte->statut);
        $this->assertSame(InscriptionStatut::PROCESSING, $cohorte->lignes->first()->statut);
    }

    public function test_les_lignes_archivees_ne_comptent_pas_pour_atteindre_6(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours);
        $ids = $this->lignesEnAttente($parcours, 7);

        $this->service()->ajouterLignes($cohorte, $ids->take(5)->all());                       // 5 en attente
        app(InscriptionService::class)->archiver(InscriptionParcours::find($ids[0])->inscription);   // -1 => 4

        $this->service()->ajouterLignes($cohorte, [$ids[5]]);                                  // 5
        $this->assertSame(CohorteStatut::EN_ATTENTE, $cohorte->fresh()->statut);

        $this->service()->ajouterLignes($cohorte, [$ids[6]]);                                  // 6
        $this->assertSame(CohorteStatut::EN_COURS, $cohorte->fresh()->statut);
    }

    public function test_apres_le_demarrage_les_nouvelles_inscriptions_sont_en_cours(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours);
        $this->remplir($cohorte, 6);

        $ids = $this->remplir($cohorte, 1);

        $ligne = InscriptionParcours::find($ids->first());
        $this->assertSame(InscriptionStatut::PROCESSING, $ligne->statut);
        $this->assertSame(today()->addDays(30)->toDateString(), $ligne->date_limite_paiement->toDateString());
    }

    // ---------- Échec ----------

    public function test_une_cohorte_non_demarree_passe_en_echec_apres_sa_date_de_fin(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(2), today()->addDays(10));
        $ids = $this->remplir($cohorte, 3);                    // 3 < 6 : ne démarrera jamais

        // Le jour de la date de fin : pas encore en échec.
        $this->travelTo(today()->addDays(10)->setTime(1, 0));
        $this->assertSame(['echecs' => 0, 'demarrees' => 0], $this->service()->actualiser());

        // Lendemain : date de fin dépassée sans démarrage.
        $this->travelTo(today()->addDay()->setTime(1, 0));
        $this->assertSame(['echecs' => 1, 'demarrees' => 0], $this->service()->actualiser());

        $this->assertSame(CohorteStatut::ECHEC, $cohorte->fresh()->statut);

        // Les lignes sont libérées : disponibles pour une autre cohorte.
        $ligne = InscriptionParcours::find($ids->first());
        $this->assertNull($ligne->id_cohorte);
        $this->assertNull($ligne->date_limite_paiement);
        $this->assertSame(InscriptionStatut::PENDING, $ligne->statut);
        $this->assertSame(0, $cohorte->lignes()->count());
    }

    public function test_on_ne_peut_plus_ajouter_a_une_cohorte_en_echec_ou_terminee(): void
    {
        $parcours = $this->creerParcours();

        $echec = $this->creerCohorte($parcours, today()->addDay(), today()->addDays(5));
        $this->travelTo(today()->addDays(6));
        $this->service()->actualiser();
        $this->assertSame(CohorteStatut::ECHEC, $echec->fresh()->statut);

        try {
            $this->service()->ajouterLignes($echec, $this->lignesEnAttente($parcours, 1)->all());
            $this->fail('Ajout à une cohorte en échec refusé attendu.');
        } catch (ValidationException) {
        }

        $this->travelBack();
        $terminee = $this->creerCohorte($parcours);
        $this->remplir($terminee, 6);
        $this->service()->terminer($terminee);

        $this->expectException(ValidationException::class);
        $this->service()->ajouterLignes($terminee, $this->lignesEnAttente($parcours, 1)->all());
    }

    // ---------- Retirer / supprimer ----------

    public function test_on_peut_retirer_une_inscription_d_une_cohorte_en_attente(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(5));
        $ids = $this->remplir($cohorte, 2);

        $this->service()->retirerLigne($cohorte, $ids->first());

        $ligne = InscriptionParcours::find($ids->first());
        $this->assertNull($ligne->id_cohorte);
        $this->assertNull($ligne->date_limite_paiement);
        $this->assertSame(InscriptionStatut::PENDING, $ligne->statut);
        $this->assertSame(1, $cohorte->lignes()->count());
    }

    public function test_on_ne_retire_plus_d_inscription_d_une_cohorte_demarree(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours);
        $ids = $this->remplir($cohorte, 6);
        $this->assertSame(CohorteStatut::EN_COURS, $cohorte->fresh()->statut);

        $this->expectException(ValidationException::class);
        $this->service()->retirerLigne($cohorte, $ids->first());
    }

    public function test_une_cohorte_vide_peut_etre_supprimee_pas_une_cohorte_avec_inscriptions(): void
    {
        $parcours = $this->creerParcours();

        $vide = $this->creerCohorte($parcours);
        $this->service()->supprimer($vide);
        $this->assertDatabaseMissing('cohortes', ['id_cohorte' => $vide->id_cohorte]);

        $pleine = $this->creerCohorte($parcours, today()->addDays(5));
        $this->remplir($pleine, 1);

        $this->expectException(ValidationException::class);
        $this->service()->supprimer($pleine);
    }

    public function test_un_parcours_utilise_par_une_cohorte_ne_peut_pas_etre_supprime(): void
    {
        $parcours = $this->creerParcours();
        $this->creerCohorte($parcours);

        $this->expectException(ValidationException::class);
        app(\App\Service\ParcoursService::class)->supprimer($parcours);
    }

    // ---------- Terminer ----------

    public function test_terminer_est_interdit_en_attente(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDays(5));
        $this->remplir($cohorte, 6);   // prête mais pas démarrée

        $this->expectException(ValidationException::class);
        $this->service()->terminer($cohorte);
    }

    public function test_terminer_complete_les_lignes_et_les_inscriptions(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours);
        $ids = $this->remplir($cohorte, 6);

        $termine = $this->service()->terminer($cohorte);

        $this->assertSame(CohorteStatut::TERMINEE, $termine->statut);
        $this->assertNotNull($termine->terminee_le);
        $ligne = InscriptionParcours::find($ids->first());
        $this->assertSame(InscriptionStatut::COMPLETED, $ligne->statut);
        $this->assertSame(InscriptionStatut::COMPLETED, $ligne->inscription->statut);

        $this->expectException(ValidationException::class);   // on ne termine pas deux fois
        $this->service()->terminer($termine);
    }

    public function test_statut_d_une_inscription_a_deux_parcours_dans_des_cohortes_differentes(): void
    {
        $a = $this->creerParcours(null, 'Cuisine N1', 255000, 1);
        $b = $this->creerParcours($a->module, 'Pâtisserie N1', 285000, 1);

        $double = $this->inscrire([$a, $b], 1000);                 // un apprenant, deux parcours
        $cohorteA = $this->creerCohorte($a);
        $this->service()->ajouterLignes($cohorteA, $double->lignes->where('id_parcours', $a->id_parcours)->pluck('id')->all());
        $this->remplir($cohorteA, 5);                              // 6 inscrits : démarre

        $this->assertSame(CohorteStatut::EN_COURS, $cohorteA->fresh()->statut);
        $this->assertSame(InscriptionStatut::PROCESSING, $double->fresh()->statut);

        $this->service()->terminer($cohorteA);

        // "a" terminé, "b" toujours en attente de cohorte : l'inscription reste en cours.
        $this->assertSame(InscriptionStatut::PROCESSING, $double->fresh()->statut);
        $this->assertSame(InscriptionStatut::PENDING, $double->fresh()->lignes->firstWhere('id_parcours', $b->id_parcours)->statut);
    }

    // ---------- Commande et HTTP ----------

    public function test_la_commande_quotidienne_actualise_les_cohortes(): void
    {
        $parcours = $this->creerParcours();
        $cohorte = $this->creerCohorte($parcours, today()->addDay(), today()->addDays(20));
        $this->remplir($cohorte, 6);

        $this->travelTo(today()->addDay()->setTime(0, 10));
        $this->artisan('cohortes:actualiser')->assertSuccessful();

        $this->assertSame(CohorteStatut::EN_COURS, $cohorte->fresh()->statut);
    }

    public function test_pages_et_flux_http(): void
    {
        $parcours = $this->creerParcours();
        $debut = today()->addDays(3)->toDateString();
        $fin = today()->addDays(40)->toDateString();

        $this->get(route('cohorte.index'))->assertOk();
        $this->get(route('cohorte.create'))->assertOk()->assertSee('Cuisine N1');

        $this->post(route('cohorte.store'), ['id_parcours' => $parcours->id_parcours, 'date_debut' => $debut, 'date_fin' => $fin])
            ->assertRedirect();
        $cohorte = Cohorte::firstOrFail();
        $this->assertSame(CohorteStatut::EN_ATTENTE, $cohorte->statut);

        $this->get(route('cohorte.show', $cohorte))->assertOk()->assertSee('En attente')->assertSee('Supprimer');
        $this->get(route('cohorte.index'))->assertOk()->assertSee($cohorte->slug);

        $ids = $this->lignesEnAttente($parcours, 2);
        $this->get(route('cohorte.inscription.create', $cohorte))->assertOk();
        $this->post(route('cohorte.inscription.store', $cohorte), ['lignes' => $ids->all()])->assertRedirect(route('cohorte.show', $cohorte));
        $this->assertSame(2, $cohorte->lignes()->count());

        $this->delete(route('cohorte.inscription.destroy', [$cohorte, $ids->first()]))->assertRedirect(route('cohorte.show', $cohorte));
        $this->assertSame(1, $cohorte->lignes()->count());

        // Terminer une cohorte en attente est refusé.
        $this->post(route('cohorte.terminer', $cohorte))->assertSessionHasErrors('cohorte');

        // Suppression d'une cohorte avec inscriptions refusée.
        $this->delete(route('cohorte.destroy', $cohorte))->assertSessionHasErrors('cohorte');
    }

    public function test_creation_http_refuse_les_dates_invalides(): void
    {
        $parcours = $this->creerParcours();

        $this->post(route('cohorte.store'), [
            'id_parcours' => $parcours->id_parcours,
            'date_debut' => today()->addDays(10)->toDateString(),
            'date_fin' => today()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('date_fin');

        $this->post(route('cohorte.store'), ['id_parcours' => $parcours->id_parcours])
            ->assertSessionHasErrors(['date_debut', 'date_fin']);

        $this->assertDatabaseCount('cohortes', 0);
    }
}
