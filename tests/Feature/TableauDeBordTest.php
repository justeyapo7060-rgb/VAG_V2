<?php

namespace Tests\Feature;

use App\Enum\InscriptionStatut;
use App\Enum\VersementStatut;
use App\Models\Apprenant;
use App\Models\InscriptionParcours;
use App\Service\ApprenantService;
use App\Service\CohorteService;
use App\Service\InscriptionService;
use App\Service\TableauDeBordService;
use App\Service\VersementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class TableauDeBordTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    private function service(): TableauDeBordService
    {
        return app(TableauDeBordService::class);
    }

    public function test_la_page_d_accueil_est_le_tableau_de_bord(): void
    {
        $this->get('/')->assertOk()->assertSee('Tableau de bord')->assertSee('Apprenants')->assertSee('Paiements reçus')->assertSee('Restes à payer');
    }

    public function test_chiffres_du_haut(): void
    {
        $parcours = $this->creerParcours(null, 'Cuisine N1', 1000, 1);
        $this->inscrire([$parcours], 100);
        $this->inscrire([$parcours], 300);

        $ind = $this->service()->indicateurs();

        $this->assertSame(2, $ind['apprenants']['total']);
        $this->assertSame(2, $ind['apprenants']['actifs']);
        $this->assertSame(400, $ind['paiements']['montant']);
        $this->assertSame(2, $ind['paiements']['nombre']);
        $this->assertSame(1600, $ind['reste']['montant']);          // 2 x 1000 - 400
        $this->assertSame(2000, $ind['reste']['total_du']);

        $this->get('/')->assertOk()->assertSee('400 FCFA')->assertSee('1 600 FCFA');
    }

    public function test_un_apprenant_sans_inscription_active_compte_dans_le_total_mais_pas_dans_les_actifs(): void
    {
        app(ApprenantService::class)->creer(['nom' => 'Sans', 'prenoms' => 'Inscription', 'email' => 'sans@test.ci', 'telephone' => '0700000000']);

        $archive = $this->inscrire([$this->creerParcours()], 100);
        app(ApprenantService::class)->archiver($archive->id_apprenant);

        $this->inscrire([$this->creerParcours(null, 'Cuisine N2', 1000, 1)], 100);

        $ind = $this->service()->indicateurs();
        $this->assertSame(3, $ind['apprenants']['total']);
        $this->assertSame(1, $ind['apprenants']['actifs']);
    }

    public function test_les_versements_annules_ou_refuses_ne_sont_pas_comptes(): void
    {
        $inscription = $this->inscrire([$this->creerParcours(null, 'Cuisine N1', 1000, 1)], 100);
        $annule = app(VersementService::class)->enregistrer($inscription, 200);
        $refuse = app(VersementService::class)->enregistrer($inscription, 50);
        $annule->update(['statut' => VersementStatut::ANNULE]);
        $refuse->update(['statut' => VersementStatut::REFUSE]);

        $ind = $this->service()->indicateurs();

        $this->assertSame(100, $ind['paiements']['montant']);
        $this->assertSame(1, $ind['paiements']['nombre']);
        $this->assertSame(250, $ind['paiements']['exclus_montant']);
        $this->assertSame(2, $ind['paiements']['exclus_nombre']);
        $this->assertSame(900, $ind['reste']['montant']);           // seuls les versements validés réduisent le reste
    }

    public function test_les_paiements_se_filtrent_sur_une_periode_sans_changer_le_reste(): void
    {
        $inscription = $this->inscrire([$this->creerParcours(null, 'Cuisine N1', 1000, 1)], 100);
        $ancien = app(VersementService::class)->enregistrer($inscription, 200);
        $ancien->update(['date_paiement' => now()->subDays(40)]);

        $tout = $this->service()->indicateurs();
        $this->assertSame(300, $tout['paiements']['montant']);

        $recent = $this->service()->indicateurs(today()->subDays(30), today());
        $this->assertSame(100, $recent['paiements']['montant']);
        $this->assertSame(1, $recent['paiements']['nombre']);

        $this->assertSame(200, $this->service()->indicateurs(today()->subDays(60), today()->subDays(35))['paiements']['montant']);
        $this->assertSame(0, $this->service()->indicateurs(today()->addDay())['paiements']['montant']);
        $this->assertSame(200, $this->service()->indicateurs(null, today()->subDays(35))['paiements']['montant']);   // fin seule

        // Le reste à payer décrit la situation actuelle : il ne dépend pas de la période.
        $this->assertSame($tout['reste']['montant'], $recent['reste']['montant']);
        $this->assertSame(700, $recent['reste']['montant']);

        $this->get('/?du=' . today()->subDays(30)->toDateString() . '&au=' . today()->toDateString())->assertOk()->assertSee('100 FCFA');
    }

    public function test_une_periode_invalide_est_refusee(): void
    {
        $this->get('/?du=' . today()->toDateString() . '&au=' . today()->subDays(5)->toDateString())->assertSessionHasErrors('au');
        $this->get('/?du=pas-une-date')->assertSessionHasErrors('du');
    }

    public function test_le_reste_exclut_les_inscriptions_archivees(): void
    {
        $parcours = $this->creerParcours(null, 'Cuisine N1', 1000, 1);
        $a = $this->inscrire([$parcours], 100);
        $this->inscrire([$parcours], 100);

        $this->assertSame(1800, $this->service()->indicateurs()['reste']['montant']);

        app(ApprenantService::class)->archiver($a->id_apprenant);

        $this->assertSame(900, $this->service()->indicateurs()['reste']['montant']);
        $this->assertSame(2, $this->service()->indicateurs()['apprenants']['total']);   // la fiche archivée reste comptée
    }

    public function test_montant_en_retard_regle_simple(): void
    {
        $inscription = $this->inscrire([$this->creerParcours(null, 'Cuisine N1', 1000, 1)], 100);
        $cohorte = $this->creerCohorte($inscription->lignes->first()->parcours);
        app(CohorteService::class)->ajouterLignes($cohorte, [$inscription->lignes->first()->id]);   // échéance = J+30

        $this->assertSame(0, $this->service()->indicateurs()['reste']['en_retard_montant']);

        $this->travelTo(today()->addDays(31));

        $ind = $this->service()->indicateurs();
        $this->assertSame(900, $ind['reste']['en_retard_montant']);
        $this->assertSame(1, $ind['reste']['en_retard_nombre']);
        $this->get('/')->assertOk()->assertSee('900 FCFA en retard');
    }

    public function test_cohortes_en_cours_et_en_attente(): void
    {
        $parcours = $this->creerParcours();
        $enCours = $this->creerCohorte($parcours);
        app(CohorteService::class)->ajouterLignes($enCours, $this->lignesEnAttente($parcours, 6)->all());   // 6 inscrits + début aujourd'hui
        $this->creerCohorte($parcours, today()->addDays(5));
        $this->creerCohorte($parcours, today()->addDays(6));

        $ind = $this->service()->indicateurs();

        $this->assertSame(1, $ind['cohortes']['en_cours']);
        $this->assertSame(2, $ind['cohortes']['en_attente']);
    }

    // ---------- Diagrammes ----------

    public function test_repartition_en_pourcentages_entiers_par_module(): void
    {
        $module = $this->creerModule('Cuisine professionnelle');
        $p1 = $this->creerParcours($module, 'Cuisine N1', 1000, 1);
        $p2 = $this->creerParcours($module, 'Cuisine N2', 1000, 2);
        $p3 = $this->creerParcours($module, 'Cuisine N3', 1000, 3);   // aucun choix

        foreach (range(1, 3) as $i) {
            $this->inscrire([$p1], 100);
        }
        $this->inscrire([$p2], 100);

        $m = $this->service()->repartitionParModule()->first();

        $this->assertSame(4, $m->total);
        $this->assertSame(4, $m->apprenants);
        $this->assertSame([3, 1, 0], $m->parcours->pluck('choix')->all());
        $this->assertSame([75, 25, 0], $m->parcours->pluck('pourcentage')->all());   // le parcours sans choix reste dans la liste, à 0 %
        $this->assertSame(100, $m->parcours->sum('pourcentage'));
    }

    public function test_les_pourcentages_totalisent_toujours_100(): void
    {
        $this->assertSame([34, 33, 33], $this->service()->pourcentagesEntiers([1, 1, 1]));
        $this->assertSame([67, 33], $this->service()->pourcentagesEntiers([2, 1]));
        $this->assertSame([0, 0], $this->service()->pourcentagesEntiers([0, 0]));
        $this->assertSame([100], $this->service()->pourcentagesEntiers([5]));

        foreach ([[1, 1, 1, 1, 1, 1, 1], [5, 3, 3, 1], [1, 2, 4, 8, 16], [7, 0, 7, 0, 7]] as $valeurs) {
            $this->assertSame(100, array_sum($this->service()->pourcentagesEntiers($valeurs)));
        }
    }

    public function test_les_choix_archives_sont_exclus_les_parcours_termines_sont_inclus(): void
    {
        $parcours = $this->creerParcours();

        $archive = $this->inscrire([$parcours], 100);
        app(ApprenantService::class)->archiver($archive->id_apprenant);

        $termine = $this->inscrire([$parcours], 100);
        $termine->lignes()->update(['statut' => InscriptionStatut::COMPLETED->value]);

        $this->inscrire([$parcours], 100);   // en attente : compté

        $m = $this->service()->repartitionParModule()->first();
        $this->assertSame(2, $m->parcours->first()->choix);
        $this->assertSame(2, $m->apprenants);
    }

    public function test_un_apprenant_avec_plusieurs_parcours_du_meme_module_ne_depasse_pas_100(): void
    {
        $module = $this->creerModule();
        $a = $this->creerParcours($module, 'Cuisine N1', 1000, 1);
        $b = $this->creerParcours($module, 'Cuisine N2', 1000, 1);
        $this->inscrire([$a, $b], 100);   // un seul apprenant, deux choix

        $m = $this->service()->repartitionParModule()->first();

        $this->assertSame(2, $m->total);                      // 2 choix
        $this->assertSame(1, $m->apprenants);                 // 1 apprenant
        $this->assertSame([50, 50], $m->parcours->pluck('pourcentage')->all());
    }

    public function test_un_module_sans_apprenant_affiche_un_message(): void
    {
        $this->creerParcours();

        $m = $this->service()->repartitionParModule()->first();
        $this->assertSame(0, $m->total);
        $this->assertSame([0], $m->parcours->pluck('pourcentage')->all());

        $this->get('/')->assertOk()->assertSee('Aucun apprenant pour ce module.')->assertSee('Cuisine N1');
    }

    public function test_les_nouveaux_modules_et_parcours_apparaissent_automatiquement_dans_l_ordre_de_creation(): void
    {
        $this->assertCount(0, $this->service()->repartitionParModule());
        $this->get('/')->assertOk()->assertSee('Aucun module pour le moment');

        $premier = $this->creerModule('Cuisine professionnelle');
        $this->travel(1)->minutes();
        $second = $this->creerModule('Pâtisserie professionnelle');
        $this->creerParcours($second, 'Pâtisserie N1', 285000, 1);

        $modules = $this->service()->repartitionParModule();
        $this->assertSame([$premier->id_module, $second->id_module], $modules->pluck('module.id_module')->all());
        $this->assertCount(0, $modules[0]->parcours);
        $this->assertSame('Pâtisserie N1', $modules[1]->parcours->first()->parcours->intitule);

        $this->get('/')->assertOk()->assertSee('Pâtisserie professionnelle')->assertSee('Pâtisserie N1')->assertSee("Ce module n'a pas encore de parcours.", false);
    }

    public function test_chaque_parcours_renvoie_vers_la_liste_filtree_des_apprenants(): void
    {
        $module = $this->creerModule();
        $p1 = $this->creerParcours($module, 'Cuisine N1', 1000, 1);
        $p2 = $this->creerParcours($module, 'Cuisine N2', 1000, 1);
        $a = $this->inscrire([$p1], 100)->apprenant;
        $b = $this->inscrire([$p2], 100)->apprenant;

        $this->get('/')->assertOk()->assertSee('parcours=' . $p1->id_parcours, false)->assertSee('canvas', false);

        $this->get(route('apprenant.index', ['parcours' => $p1->id_parcours]))
            ->assertOk()
            ->assertSee($a->matricule)
            ->assertDontSee($b->matricule);
    }

    public function test_le_filtre_par_parcours_ignore_les_inscriptions_archivees(): void
    {
        $p = $this->creerParcours();
        $archive = $this->inscrire([$p], 100)->apprenant;
        app(ApprenantService::class)->archiver($archive->id_apprenant);
        $actif = $this->inscrire([$p], 100)->apprenant;

        $this->get(route('apprenant.index', ['parcours' => $p->id_parcours]))
            ->assertSee($actif->matricule)
            ->assertDontSee($archive->matricule);
    }

    // ---------- Export ----------

    public function test_export_csv(): void
    {
        $parcours = $this->creerParcours(null, 'Cuisine N1', 1000, 1);
        $this->inscrire([$parcours], 100);

        $reponse = $this->get(route('dashboard.export'));

        $reponse->assertOk();
        $this->assertStringContainsString('text/csv', $reponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="tableau-de-bord-' . now()->format('Y-m-d') . '.csv"', $reponse->headers->get('Content-Disposition'));

        $contenu = $reponse->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenu);                       // BOM UTF-8 pour Excel

        // fputcsv met entre guillemets les champs contenant des espaces : on les retire pour comparer.
        $texte = str_replace('"', '', $contenu);
        $this->assertStringContainsString('Apprenants (fiches enregistrées);1', $texte);
        $this->assertStringContainsString('Paiements reçus (FCFA);100', $texte);
        $this->assertStringContainsString('Restes à payer (FCFA);900', $texte);
        $this->assertStringContainsString('Cuisine professionnelle;Cuisine N1;1;100;1', $texte);   // module;parcours;choix;part;apprenants
    }

    public function test_export_csv_respecte_la_periode_et_la_valide(): void
    {
        $inscription = $this->inscrire([$this->creerParcours()], 100);
        app(VersementService::class)->enregistrer($inscription, 200)->update(['date_paiement' => now()->subDays(40)]);

        $contenu = str_replace('"', '', $this->get(route('dashboard.export', ['du' => today()->subDays(30)->toDateString(), 'au' => today()->toDateString()]))->getContent());

        $this->assertStringContainsString('Paiements reçus (FCFA);100', $contenu);
        $this->assertStringContainsString('du ' . today()->subDays(30)->format('d/m/Y'), $contenu);

        $this->get(route('dashboard.export', ['du' => today()->toDateString(), 'au' => today()->subDay()->toDateString()]))->assertSessionHasErrors('au');
    }
}
