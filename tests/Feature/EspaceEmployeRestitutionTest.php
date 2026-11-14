<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Commande;
use App\Models\Employe;
use App\Models\Restitution;
use App\Services\ChangerStatutCommande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreeDonneesTest;
use Tests\TestCase;

class EspaceEmployeRestitutionTest extends TestCase
{
    use RefreshDatabase, CreeDonneesTest;

    private function commandePrete(Employe $employe): array
    {
        $commande = $this->creerCommande(null, $employe->pressing);
        $service = app(ChangerStatutCommande::class);
        $service->executer($commande->idCommande, Commande::STATUT_EN_TRAITEMENT, $employe->idEmploye);
        $service->executer($commande->idCommande, Commande::STATUT_PRETE, $employe->idEmploye);
        $articles = collect([
            ['typeArticle' => 'Chemise', 'quantite' => 3],
            ['typeArticle' => 'Pantalon', 'quantite' => 2],
        ])->map(fn (array $data) => Article::create([...$data, 'idCommande' => $commande->idCommande]));

        return [$commande, $articles];
    }

    public function test_page_restitution_affiche_une_ligne_par_type_et_les_quantites_enregistrees(): void
    {
        $employe = $this->creerEmploye();
        $this->actingAs($employe->utilisateur);
        [$commande, $articles] = $this->commandePrete($employe);

        $response = $this->get('/employe/commandes/'.$commande->idCommande.'/restitution')->assertOk();
        foreach ($articles as $article) {
            $response->assertSee($article->typeArticle)
                ->assertSee('name="quantitesPresentees['.$article->idArticle.']"', false)
                ->assertSee('value="'.$article->quantite.'"', false);
        }
    }

    public function test_quantite_manquante_refuse_la_restitution_et_indique_le_manque(): void
    {
        $employe = $this->creerEmploye();
        $this->actingAs($employe->utilisateur);
        [$commande, $articles] = $this->commandePrete($employe);
        $premiere = $articles->first();
        $quantites = $articles->mapWithKeys(fn (Article $article) => [$article->idArticle => $article->quantite])->all();
        $quantites[$premiere->idArticle] = 2;
        $url = '/employe/commandes/'.$commande->idCommande.'/restitution';
        $message = 'Restitution refusée, des articles manquent : Chemise : 1 manquant sur 3. La commande reste prête.';

        $this->from($url)->post($url, [
            'quantitesPresentees' => $quantites,
            'observation' => 'Une pièce manque',
        ])->assertRedirect($url)
            ->assertSessionHasErrors(['restitution' => $message])
            ->assertSessionHasInput('quantitesPresentees.'.$premiere->idArticle, 2);

        $this->assertSame(0, Restitution::count());
        $this->assertSame(Commande::STATUT_PRETE, $commande->fresh()->statut);
        $this->get($url)->assertOk()
            ->assertSee('name="quantitesPresentees['.$premiere->idArticle.']"', false)
            ->assertSee('value="2"', false);

        $this->withViewErrors(['restitution' => $message])
            ->view('employe.commandes.restitution', ['commande' => $commande->fresh()->load('articles')])
            ->assertSee($message);
    }

    public function test_quantite_manquante_ne_cree_aucune_anomalie(): void
    {
        $employe = $this->creerEmploye();
        $this->actingAs($employe->utilisateur);
        [$commande, $articles] = $this->commandePrete($employe);
        $quantites = $articles->mapWithKeys(fn (Article $article) => [$article->idArticle => 0])->all();

        $this->post('/employe/commandes/'.$commande->idCommande.'/restitution', ['quantitesPresentees' => $quantites])
            ->assertRedirect()
            ->assertSessionHasErrors(['restitution' => 'Restitution refusée, des articles manquent : Chemise : 3 manquants sur 3 ; Pantalon : 2 manquants sur 2. La commande reste prête.']);

        $this->assertSame(0, DB::table('anomalie')->count());
        $this->assertSame(0, Restitution::count());
        $this->assertSame(Commande::STATUT_PRETE, $commande->fresh()->statut);
    }

    public function test_restitution_complete_depuis_interface_recupere_commande_et_cree_restitution_conforme(): void
    {
        $employe = $this->creerEmploye();
        $this->actingAs($employe->utilisateur);
        [$commande, $articles] = $this->commandePrete($employe);
        $quantites = $articles->mapWithKeys(fn (Article $article) => [$article->idArticle => $article->quantite])->all();
        $url = '/employe/commandes/'.$commande->idCommande.'/restitution';

        $this->post($url, ['quantitesPresentees' => $quantites, 'observation' => 'Tout est présent'])
            ->assertRedirect('/employe/commandes/'.$commande->idCommande)
            ->assertSessionHas('restitution_resultat', 'Restitution conforme enregistrée.');
        $this->assertSame(Commande::STATUT_RECUPEREE, $commande->fresh()->statut);
        $this->assertSame('CONFORME', Restitution::where('idCommande', $commande->idCommande)->firstOrFail()->statut);
    }

    public function test_restitution_d_une_commande_d_un_autre_pressing_est_404(): void
    {
        $employe = $this->creerEmploye();
        $this->actingAs($employe->utilisateur);
        $autreEmploye = $this->creerEmploye();
        [$commande] = $this->commandePrete($autreEmploye);

        $this->post('/employe/commandes/'.$commande->idCommande.'/restitution', [
            'quantitesPresentees' => [],
        ])->assertNotFound();
        $this->assertSame(0, DB::table('anomalie')->count());
        $this->assertSame(0, Restitution::count());
    }
}
