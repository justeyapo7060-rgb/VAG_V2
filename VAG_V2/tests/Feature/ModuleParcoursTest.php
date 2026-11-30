<?php

namespace Tests\Feature;

use App\Service\ModuleService;
use App\Service\ParcoursService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreeDonnees;
use Tests\TestCase;

class ModuleParcoursTest extends TestCase
{
    use CreeDonnees, RefreshDatabase;

    public function test_un_parcours_appartient_a_un_module_avec_prix_et_duree(): void
    {
        $module = $this->creerModule();
        $parcours = app(ParcoursService::class)->creer([
            'id_module' => $module->id_module, 'intitule' => '  Commis de cuisine ', 'duree_mois' => 3, 'prix' => 640000,
        ]);

        $this->assertSame('Commis de cuisine', $parcours->intitule); // saisi tel quel, simplement trimé
        $this->assertSame(3, $parcours->duree_mois);
        $this->assertSame(640000, $parcours->prix);
        $this->assertTrue($parcours->module->is($module));
        $this->assertSame(90, $parcours->duree_jours);               // 3 mois x 30 jours
    }

    public function test_intitule_unique_dans_un_meme_module_mais_pas_entre_modules(): void
    {
        $service = app(ParcoursService::class);
        $a = $this->creerModule('Cuisine professionnelle');
        $b = $this->creerModule('Pâtisserie professionnelle');

        $service->creer(['id_module' => $a->id_module, 'intitule' => 'N1', 'duree_mois' => 1, 'prix' => 1000]);
        // Même intitulé dans un autre module : autorisé.
        $service->creer(['id_module' => $b->id_module, 'intitule' => 'N1', 'duree_mois' => 1, 'prix' => 1000]);

        $this->expectException(ValidationException::class);
        $service->creer(['id_module' => $a->id_module, 'intitule' => 'N1', 'duree_mois' => 2, 'prix' => 2000]);
    }

    public function test_prix_et_duree_doivent_etre_positifs(): void
    {
        $module = $this->creerModule();

        $this->expectException(ValidationException::class);
        app(ParcoursService::class)->creer(['id_module' => $module->id_module, 'intitule' => 'X', 'duree_mois' => 0, 'prix' => 1000]);
    }

    public function test_un_parcours_utilise_par_une_inscription_ne_peut_pas_etre_supprime(): void
    {
        $parcours = $this->creerParcours();
        $this->inscrire([$parcours], 1000);

        $this->expectException(ValidationException::class);
        app(ParcoursService::class)->supprimer($parcours);
    }

    public function test_un_parcours_sans_inscription_peut_etre_supprime(): void
    {
        $parcours = $this->creerParcours();

        app(ParcoursService::class)->supprimer($parcours);

        $this->assertDatabaseMissing('parcours', ['id_parcours' => $parcours->id_parcours]);
    }

    public function test_un_module_avec_des_parcours_ne_peut_pas_etre_supprime(): void
    {
        $parcours = $this->creerParcours();

        $this->expectException(ValidationException::class);
        app(ModuleService::class)->supprimer($parcours->module);
    }

    public function test_pages_et_creation_via_http(): void
    {
        $this->get(route('module.index'))->assertOk();
        $this->get(route('module.create'))->assertOk();

        $this->post(route('module.store'), ['intitule' => 'Cuisine professionnelle'])
            ->assertRedirect(route('module.index'));
        $module = \App\Models\Module::first();
        $this->assertSame('Cuisine professionnelle', $module->intitule);

        // Formulaire d'ajout de parcours : le module est présélectionné.
        $this->get(route('parcours.create', ['module' => $module->id_module]))->assertOk()->assertSee('Cuisine professionnelle');

        $this->post(route('parcours.store'), [
            'id_module' => $module->id_module, 'intitule' => 'Cuisine N1', 'duree_mois' => 1, 'prix' => 255000,
        ])->assertRedirect(route('module.show', $module));

        $this->get(route('module.show', $module))->assertOk()->assertSee('Cuisine N1');
        $this->assertDatabaseHas('parcours', ['intitule' => 'Cuisine N1', 'prix' => 255000, 'duree_mois' => 1]);
    }

    public function test_formulaire_parcours_refuse_les_valeurs_invalides(): void
    {
        $module = $this->creerModule();

        $this->post(route('parcours.store'), ['id_module' => $module->id_module, 'intitule' => '', 'duree_mois' => 0, 'prix' => -5])
            ->assertSessionHasErrors(['intitule', 'duree_mois', 'prix']);
    }
}
