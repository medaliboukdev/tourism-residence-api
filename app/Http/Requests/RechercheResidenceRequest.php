<?php

namespace App\Http\Requests;

use App\Data\CriteresRechercheResidenceData;
use App\Enums\TriResidenceEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class RechercheResidenceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->query();
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            /**
             * Partie du nom de la résidence, sans distinction de casse ni d’accents.
             *
             * @example terrasses
             */
            'nom' => ['nullable', 'string', 'max:255'],
            /**
             * Ville ou partie de la destination. Par exemple, evian correspond à Évian-les-Bains.
             *
             * @example evian
             */
            'destination' => ['nullable', 'string', 'max:255'],
            /**
             * Code exact du type proposé, même si son stock est nul. Le stock total inclut tous les types.
             *
             * @example cottage
             */
            'type_hebergement' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            /**
             * Critère de tri parmi la popularité (par défaut), le prix standard et le stock total.
             *
             * @example prix
             */
            'sort' => ['nullable', 'string', Rule::enum(TriResidenceEnum::class)],
            /**
             * Ordre croissant (`asc`) ou décroissant (`desc`, par défaut).
             *
             * @example asc
             */
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            /**
             * Numéro de la page à consulter, à partir de 1.
             *
             * @example 1
             */
            'page' => ['nullable', 'integer', 'min:1', 'max:'.CriteresRechercheResidenceData::PAGE_MAX],
            /**
             * Nombre de résidences par page, de 1 à 100 (15 par défaut).
             *
             * @example 15
             */
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.CriteresRechercheResidenceData::PAR_PAGE_MAX],
        ];
    }
}
