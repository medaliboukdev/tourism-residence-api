<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreerResidenceRequest;
use App\Http\Requests\ModifierResidenceRequest;
use App\Http\Requests\RechercheResidenceRequest;
use App\Http\Resources\ResidenceDetailResource;
use App\Http\Resources\ResidenceResource;
use App\Models\Residence;
use App\Services\GestionResidencesService;
use App\Services\ListerResidencesService;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ResidenceController extends Controller
{
    public function __construct(private readonly GestionResidencesService $residences) {}

    /**
     * Rechercher et trier les résidences
     *
     * Les résidences doivent satisfaire tous les filtres fournis. Le nom et la destination
     * acceptent une partie du texte, sans distinction de casse ni d’accents.
     *
     * Le filtre `type_hebergement` retient les résidences qui proposent le type exact demandé,
     * même si son stock est nul. Le `stock_total` inclut tous les types d’hébergement.
     *
     * Par défaut, la liste affiche 15 résidences par page, par popularité décroissante.
     * Le tri par prix utilise le tarif standard. En cas d’égalité, l’identifiant le plus bas passe en premier.
     */
    public function index(RechercheResidenceRequest $request, ListerResidencesService $listerResidences): AnonymousResourceCollection
    {
        return ResidenceResource::collection($listerResidences->executer($request->validated()));
    }

    /**
     * Consulter la fiche d’une résidence
     *
     * La fiche présente la description, les tarifs en euros et le stock total de la résidence.
     * Chaque hébergement indique sa capacité maximale, son stock et ses photos dans l’ordre d’ajout.
     * Chaque photo possède un identifiant qui permet de la supprimer individuellement.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    public function show(Residence $residence): ResidenceDetailResource
    {
        return new ResidenceDetailResource($this->residences->chargerDetail($residence));
    }

    /**
     * Créer une résidence
     *
     * Indiquez le prix standard en euros et, si une promotion est en cours, le prix promotionnel.
     * La nouvelle résidence a un stock total de zéro. Ajoutez ensuite ses hébergements
     * en utilisant l’identifiant renvoyé dans la réponse.
     */
    public function store(CreerResidenceRequest $request): ResidenceDetailResource
    {
        $residence = $this->residences->creer($request->donnees());

        /** @status 201 */
        return new ResidenceDetailResource($residence);
    }

    /**
     * Modifier la fiche d’une résidence
     *
     * Seuls les champs fournis changent. Pour mettre fin à une promotion sans modifier
     * le prix standard, envoyez `{"prix_promo": null}`. Les hébergements restent inchangés.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    public function update(ModifierResidenceRequest $request, Residence $residence): ResidenceDetailResource
    {
        return new ResidenceDetailResource($this->residences->modifier($residence, $request->donnees()));
    }

    /**
     * Supprimer une résidence
     *
     * Cette opération supprime définitivement la résidence, tous ses hébergements et les
     * références à leurs photos. Les fichiers restent disponibles chez leur hébergeur.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    public function destroy(Residence $residence): Response
    {
        $this->residences->supprimer($residence);

        return response()->noContent();
    }
}
