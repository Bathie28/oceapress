<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreeDonneesTest;
use Tests\TestCase;

class GabaritCommunTest extends TestCase
{
    use RefreshDatabase, CreeDonneesTest;

    public function test_page_de_connexion_utilise_le_gabarit_et_preserve_ses_champs(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-layout="oceapress"', false)
            ->assertSee('OceaPress')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Se connecter');
    }

    public function test_formulaire_de_connexion_utilise_les_classes_communes_de_champ_et_libelle(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('class="block mb-1 text-sm font-medium text-[#64748B]"', false)
            ->assertSee('class="block w-full rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-[#0F172A] focus:border-[#2563EB] focus:outline-none"', false);
    }

    public function test_regle_globale_des_boutons_ne_surgreffe_plus_les_classes(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('button:not([class]), .op-button-primary { border: 0; border-radius: 9999px; background: #2563EB; color: #fff !important; padding: .7rem 1.15rem; font-weight: 650; cursor: pointer; }', false)
            ->assertDontSee('border-radius: 9999px !important', false);
    }

    public function test_accueil_employe_utilise_le_gabarit_et_sa_navigation(): void
    {
        $employe = $this->creerEmploye();

        $this->actingAs($employe->utilisateur)->get('/employe')->assertOk()
            ->assertSee('data-layout="connecte"', false)
            ->assertSee('viewBox="0 0 256 256"', false) // symbole du logo (composant x-logo)
            ->assertSee('OceaPress')
            ->assertSee('href="'.route('employe.commandes.index').'"', false)
            ->assertSee('href="'.route('employe.commandes.create').'"', false)
            ->assertSee('href="'.route('employe.scan').'"', false)
            ->assertSee('href="'.route('employe.tableau-de-bord').'"', false);
    }

    public function test_page_d_accueil_publique_utilise_le_gabarit(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-layout="oceapress"', false)
            ->assertSee('OceaPress')
            ->assertSee('href="'.route('login').'"', false);
    }
}
