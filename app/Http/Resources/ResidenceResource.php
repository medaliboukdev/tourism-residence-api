<?php

namespace App\Http\Resources;

use App\Models\Residence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Residence */
class ResidenceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /**
             * Identifiant de la résidence à utiliser pour consulter sa fiche ou gérer ses hébergements.
             *
             * @example 12
             */
            'id' => $this->id,
            /**
             * Nom de la résidence affiché dans le catalogue.
             *
             * @example Les Balcons du Lac
             */
            'nom' => $this->nom,
            /**
             * Ville ou destination touristique où se situe la résidence.
             *
             * @example Annecy
             */
            'destination' => $this->destination,
            /**
             * Score de popularité de la résidence. Par défaut, les scores les plus élevés apparaissent en premier.
             *
             * @example 85
             */
            'indice_popularite' => $this->indice_popularite,
            /**
             * Tarif standard en euros, affiché avec deux décimales. Le tri par prix utilise ce tarif.
             *
             * @example "129.90"
             */
            'prix' => $this->prix,
            /**
             * Tarif promotionnel en euros avec deux décimales, ou `null` en l’absence de promotion.
             *
             * @example "99.90"
             * @example null
             */
            'prix_promo' => $this->prix_promo,
            /**
             * Nombre de logements disponibles dans toute la résidence, tous types confondus, même après filtrage par type.
             *
             * @example 3
             */
            'stock_total' => (int) $this->stock_total,
        ];
    }
}
