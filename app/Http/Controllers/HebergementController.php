<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreerHebergementRequest;
use App\Http\Requests\ModifierHebergementRequest;
use App\Http\Resources\HebergementResource;
use App\Models\Hebergement;
use App\Models\PhotoHebergement;
use App\Models\Residence;
use App\Services\GestionHebergementsService;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Response;

class HebergementController extends Controller
{
    public function __construct(private readonly GestionHebergementsService $hebergements) {}

    /**
     * Ajouter un hébergement à une résidence
     *
     * Le champ `stock` indique le nombre de logements disponibles et s’ajoute au stock total
     * de la résidence. La `capacite_maximale` indique le nombre de personnes par logement.
     * Pour joindre des photos, envoyez leurs URL dans `urls_photos`. La réponse fournit
     * l’identifiant et l’URL de chaque photo dans `photos`.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    public function store(CreerHebergementRequest $request, Residence $residence): HebergementResource
    {
        $hebergement = $this->hebergements->creer($residence, $request->donnees());

        /** @status 201 */
        return new HebergementResource($hebergement);
    }

    /**
     * Modifier un hébergement
     *
     * Envoyez uniquement les champs à modifier. Un stock de zéro conserve l’hébergement
     * au catalogue et indique qu’aucun logement de cette catégorie n’est disponible.
     *
     * Omettez `urls_photos` pour conserver les photos ou envoyez `[]` pour toutes les retirer.
     * Une nouvelle liste remplace toutes les photos et leur attribue de nouveaux identifiants.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    #[PathParameter('hebergement', description: 'Identifiant d’un hébergement de cette résidence.', example: 1)]
    public function update(ModifierHebergementRequest $request, Residence $residence, Hebergement $hebergement): HebergementResource
    {
        return new HebergementResource($this->hebergements->modifier($residence, $hebergement, $request->donnees()));
    }

    /**
     * Supprimer un hébergement
     *
     * La suppression retire définitivement l’hébergement et les références à ses photos.
     * Son stock est déduit du total de la résidence. La résidence reste au catalogue,
     * même après la suppression de son dernier hébergement.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    #[PathParameter('hebergement', description: 'Identifiant d’un hébergement de cette résidence.', example: 1)]
    public function destroy(Residence $residence, Hebergement $hebergement): Response
    {
        $this->hebergements->supprimer($hebergement);

        return response()->noContent();
    }

    /**
     * Retirer une photo d’un hébergement
     *
     * Utilisez l’identifiant de la photo indiqué dans la fiche de la résidence.
     * Seule la référence sélectionnée est supprimée, même si une autre photo utilise
     * la même URL. Le fichier distant et le stock de l’hébergement restent inchangés.
     */
    #[PathParameter('residence', description: 'Identifiant de la résidence dans le catalogue.', example: 1)]
    #[PathParameter('hebergement', description: 'Identifiant d’un hébergement de cette résidence.', example: 1)]
    #[PathParameter('photo', description: 'Identifiant de la photo parmi celles de cet hébergement.', example: 1)]
    public function destroyPhoto(Residence $residence, Hebergement $hebergement, PhotoHebergement $photo): Response
    {
        $photo->delete();

        return response()->noContent();
    }
}
