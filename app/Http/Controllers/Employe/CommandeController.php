<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Pressing;
use App\Models\Tarif;
use App\Services\ChangerStatutCommande;
use App\Services\EnregistrerCommande;
use App\Services\EnregistrerPhoto;
use App\Services\EnregistrerRestitution;
use App\Services\RechercherClient;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Illuminate\View\View;

class CommandeController extends Controller
{
    private const STATUTS = [
        Commande::STATUT_EN_ATTENTE,
        Commande::STATUT_EN_TRAITEMENT,
        Commande::STATUT_PRETE,
        Commande::STATUT_RECUPEREE,
        Commande::STATUT_ANNULEE,
    ];

    public function index(Request $request): View
    {
        $query = Commande::query()
            ->with('client.utilisateur')
            ->where('idPressing', $this->pressingActif($request));
        $statut = $request->query('statut');

        if (is_string($statut) && in_array($statut, self::STATUTS, true)) {
            $query->where('statut', $statut);
        }

        return view('employe.commandes.index', [
            'commandes' => $query->orderByDesc('dateCreation')->get(),
            'statuts' => self::STATUTS,
            'statutSelectionne' => $statut,
        ]);
    }

    public function show(Request $request, int $commande): View
    {
        $commande = Commande::query()
            ->with(['client.utilisateur', 'articles.photos', 'historiques', 'facture'])
            ->where('idPressing', $this->pressingActif($request))
            ->whereKey($commande)
            ->firstOrFail();

        return view('employe.commandes.show', compact('commande'));
    }

    public function create(Request $request): View
    {
        $pressing = Pressing::findOrFail($this->pressingActif($request));
        $mode = old('modeFacturation', $request->query('modeFacturation', Commande::MODE_FACTURATION_PIECE));
        if (! is_string($mode) || ! isset(Tarif::FORMULES_PAR_MODE[$mode])
            || (! $pressing->pesee && $mode === Commande::MODE_FACTURATION_POIDS)) {
            $mode = Commande::MODE_FACTURATION_PIECE;
        }
        $formules = Tarif::FORMULES_PAR_MODE[$mode];
        $formule = old('formule', $request->query('formule', $formules[0]));
        if (! in_array($formule, $formules, true)) {
            $formule = $formules[0];
        }
        $typesArticles = $mode === Commande::MODE_FACTURATION_PIECE
            ? $pressing->typesPourFormule($formule)
            : collect(Tarif::FORMULES_PAR_MODE[Commande::MODE_FACTURATION_PIECE])
                ->flatMap(fn (string $formulePiece) => $pressing->typesPourFormule($formulePiece))
                ->unique()
                ->sort()
                ->values()
                ->all();

        return view('employe.commandes.create', [
            'pesee' => $pressing->pesee,
            'typesArticles' => $typesArticles,
            'modeInitial' => $mode,
            'formuleInitiale' => $formule,
        ]);
    }

    public function types(Request $request): JsonResponse
    {
        $formulesConnues = collect(Tarif::FORMULES_PAR_MODE)->flatten()->unique()->values()->all();
        $validated = $request->validate([
            'formule' => ['required', 'string', 'in:'.implode(',', $formulesConnues)],
            'modeFacturation' => ['sometimes', 'string', 'in:PIECE,POIDS'],
        ]);
        $pressing = Pressing::findOrFail($this->pressingActif($request));
        $mode = $validated['modeFacturation'] ?? Commande::MODE_FACTURATION_PIECE;
        $types = $mode === Commande::MODE_FACTURATION_PIECE
            ? $pressing->typesPourFormule($validated['formule'])
            : collect(Tarif::FORMULES_PAR_MODE[Commande::MODE_FACTURATION_PIECE])
                ->flatMap(fn (string $formulePiece) => $pressing->typesPourFormule($formulePiece))
                ->unique()
                ->sort()
                ->values()
                ->all();

        return response()->json(['types' => $types]);
    }

    public function rechercherClient(Request $request, RechercherClient $rechercherClient): JsonResponse
    {
        $donnees = $request->validate([
            'email' => ['nullable', 'email', 'max:190', 'required_without:telephone'],
            'telephone' => ['nullable', 'string', 'max:30', 'required_without:email'],
        ]);
        $utilisateur = $rechercherClient->executer($donnees['email'] ?? null, $donnees['telephone'] ?? null);

        if ($utilisateur === null) {
            return response()->json(['message' => 'Aucun client trouvé.'], 404);
        }

        $nomComplet = trim($utilisateur->prenom.' '.$utilisateur->nom);
        $clientDeCePressing = Commande::query()
            ->where('idClient', $utilisateur->idUtilisateur)
            ->where('idPressing', $this->pressingActif($request))
            ->exists();

        if (! $clientDeCePressing) {
            return response()->json([
                'nom' => $nomComplet,
                'telephone' => $utilisateur->telephone,
            ]);
        }

        return response()->json([
            'prenom' => $utilisateur->prenom,
            'nom' => $utilisateur->nom,
            'email' => $utilisateur->email,
            'telephone' => $utilisateur->telephone,
        ]);
    }

    public function store(Request $request, EnregistrerCommande $enregistrerCommande): RedirectResponse
    {
        $modeDemande = $request->input('modeFacturation');
        $formulesAutorisees = is_string($modeDemande) ? (Tarif::FORMULES_PAR_MODE[$modeDemande] ?? []) : [];
        $validated = $request->validate([
            'client.email' => ['required', 'email', 'max:190'],
            'client.nom' => ['required', 'string', 'max:100'],
            'client.prenom' => ['required', 'string', 'max:100'],
            'client.telephone' => ['nullable', 'string', 'max:30'],
            'articles' => ['nullable', 'array'],
            'articles.*.type' => ['nullable', 'string', 'max:100'],
            'articles.*.couleur' => ['nullable', 'string', 'max:60'],
            'articles.*.description' => ['nullable', 'string'],
            'articles.*.quantite' => ['nullable', 'integer', 'min:0'],
            'modeFacturation' => ['required', 'string', 'in:PIECE,POIDS'],
            'formule' => ['required', 'string', 'in:'.implode(',', $formulesAutorisees)],
            'poids' => ['required_if:modeFacturation,POIDS', 'nullable', 'numeric', 'gt:0', 'regex:/^\\d+(?:\\.\\d)?$/'],
        ]);

        $articles = collect($validated['articles'] ?? [])
            ->map(fn (array $article) => [...$article, 'type' => trim((string) ($article['type'] ?? ''))])
            ->filter(fn (array $article) => $article['type'] !== '' && (int) ($article['quantite'] ?? 0) > 0)
            ->values()
            ->all();
        if ($articles === []) {
            return back()->withErrors(['commande' => 'Ajoutez au moins un article avec une quantité supérieure ou égale à 1'])->withInput();
        }
        $client = $validated['client'];

        try {
            $commande = $enregistrerCommande->executer(
                $client,
                $articles,
                $request->user()->employe->idEmploye,
                $this->pressingActif($request),
                $validated['modeFacturation'],
                $validated['formule'],
                isset($validated['poids']) ? (float) $validated['poids'] : null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['commande' => $exception->getMessage()])->withInput();
        }

        $redirection = redirect()->route('employe.commandes.show', $commande->idCommande);
        if ($commande->motDePasseProvisoire !== null) {
            $redirection->with('motDePasseProvisoire', $commande->motDePasseProvisoire);
        }

        return $redirection;
    }

    public function updateStatus(Request $request, int $commande, ChangerStatutCommande $changerStatutCommande): RedirectResponse
    {
        $commande = $this->commandeDuPressing($request, $commande);
        $validated = $request->validate([
            'nouveauStatut' => ['required', 'string', 'in:'.implode(',', self::STATUTS)],
            'commentaire' => ['nullable', 'string'],
        ]);

        try {
            $changerStatutCommande->executer(
                $commande->idCommande,
                $validated['nouveauStatut'],
                $request->user()->employe->idEmploye,
                $validated['commentaire'] ?? null,
            );
        } catch (RuntimeException $exception) {
            return redirect()->route('employe.commandes.show', $commande->idCommande)
                ->withErrors(['statut' => $exception->getMessage()]);
        }

        return redirect()->route('employe.commandes.show', $commande->idCommande);
    }

    public function createRestitution(Request $request, int $commande): View
    {
        $commande = $this->commandeDuPressing($request, $commande);
        $commande->load('articles');

        return view('employe.commandes.restitution', compact('commande'));
    }

    public function storeRestitution(Request $request, int $commande, EnregistrerRestitution $enregistrerRestitution, EnregistrerPhoto $enregistrerPhoto): RedirectResponse
    {
        $commande = $this->commandeDuPressing($request, $commande);
        $validated = $request->validate([
            'quantitesPresentees' => ['sometimes', 'array'],
            'quantitesPresentees.*' => ['integer', 'min:0'],
            'observation' => ['nullable', 'string'],
            'photos' => ['sometimes', 'array'],
            'photos.*' => ['nullable', 'file', 'max:5120'],
        ]);

        foreach ($validated['photos'] ?? [] as $idArticle => $fichier) {
            if ($fichier === null) {
                continue;
            }
            try {
                $enregistrerPhoto->valider($fichier);
            } catch (RuntimeException $exception) {
                return redirect()->route('employe.commandes.restitution.create', $commande->idCommande)
                    ->withErrors(['photos.'.$idArticle => $exception->getMessage()])
                    ->withInput();
            }
        }

        try {
            $resultat = $enregistrerRestitution->executer(
                $commande->idCommande,
                $request->user()->employe->idEmploye,
                $validated['quantitesPresentees'] ?? [],
                $validated['observation'] ?? null,
                $validated['photos'] ?? [],
            );
        } catch (RuntimeException $exception) {
            return redirect()->route('employe.commandes.show', $commande->idCommande)
                ->withErrors(['restitution' => $exception->getMessage()]);
        }

        if ($resultat['restitution'] === null) {
            return redirect()->route('employe.commandes.restitution.create', $commande->idCommande)
                ->withErrors(['restitution' => $this->messageRestitutionRefusee($resultat['manquants'])])
                ->withInput();
        }

        return redirect()->route('employe.commandes.show', $commande->idCommande)
            ->with('restitution_resultat', 'Restitution conforme enregistrée.');
    }

    /** @param list<array{type: string, presentee: int, enregistree: int, manque: int}> $manquants */
    private function messageRestitutionRefusee(array $manquants): string
    {
        $details = array_map(
            fn (array $ligne): string => $ligne['type'].' : '.$ligne['manque'].' manquant'.($ligne['manque'] > 1 ? 's' : '').' sur '.$ligne['enregistree'],
            $manquants,
        );

        return 'Restitution refusée, des articles manquent : '.implode(' ; ', $details).'. La commande reste prête.';
    }

    private function commandeDuPressing(Request $request, int $idCommande): Commande
    {
        return Commande::query()
            ->where('idPressing', $this->pressingActif($request))
            ->whereKey($idCommande)
            ->firstOrFail();
    }

    private function pressingActif(Request $request): int
    {
        return $request->user()->employe->pressingActif();
    }
}
