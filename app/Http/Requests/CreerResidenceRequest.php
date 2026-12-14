<?php

namespace App\Http\Requests;

use App\Data\DonneesResidenceData;
use Illuminate\Foundation\Http\FormRequest;

class CreerResidenceRequest extends FormRequest
{
    protected const PRESENCE = ['required'];

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $presence = static::PRESENCE;
        $prix = ['numeric', 'decimal:0,2', 'between:0,99999999.99'];

        return [
            /**
             * Nom de la résidence affiché dans le catalogue.
             *
             * @example Les Balcons du Lac
             */
            'nom' => [...$presence, 'string', 'max:255'],
            /**
             * Destination touristique de la résidence.
             *
             * @example Annecy
             */
            'destination' => [...$presence, 'string', 'max:255'],
            /**
             * Présentation de la résidence et de ses équipements sur la fiche détaillée.
             *
             * @example Résidence avec piscine et accès direct au lac.
             */
            'description' => [...$presence, 'string', 'max:16383'],
            /**
             * Score utilisé pour classer les résidences. Par défaut, les scores les plus élevés apparaissent en premier.
             *
             * @example 85
             */
            'indice_popularite' => [...$presence, 'integer', 'between:0,4294967295'],
            /**
             * Tarif standard en euros, avec deux décimales au maximum. Le tri par prix utilise ce montant.
             *
             * @example 129.90
             */
            'prix' => [...$presence, ...$prix],
            /**
             * Tarif promotionnel en euros. Lors d’une modification, envoyez `null` pour retirer la promotion.
             *
             * @example 99.90
             */
            'prix_promo' => ['nullable', ...$prix],
        ];
    }

    public function donnees(): DonneesResidenceData
    {
        return DonneesResidenceData::depuisDonneesValidees($this->validated());
    }
}
