<?php

namespace App\Http\Resources;

use App\Models\Hebergement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Hebergement */
class HebergementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /**
             * Identifiant de l’hébergement au sein du catalogue.
             *
             * @example 34
             */
            'id' => $this->id,
            /**
             * Nom de l’hébergement sur la fiche de la résidence.
             *
             * @example Cottage familial
             */
            'nom' => $this->nom,
            /**
             * Code du type de logement à utiliser dans le filtre `type_hebergement`.
             *
             * @example cottage
             */
            'type' => $this->type,
            /**
             * Nombre de logements disponibles pour cet hébergement. Zéro indique une rupture de stock.
             *
             * @example 3
             */
            'stock' => $this->stock,
            /**
             * Nombre maximal de personnes que peut accueillir un seul logement.
             *
             * @example 4
             */
            'capacite_maximale' => $this->capacite_maximale,
            /**
             * Photos de l’hébergement par ordre d’ajout. La liste est vide si aucune photo n’est associée.
             *
             * @example [{"id":56,"url":"https://example.com/photos/cottage.jpg"}]
             */
            'photos' => PhotoHebergementResource::collection($this->photos),
        ];
    }
}
