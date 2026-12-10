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
            'nom' => [...$presence, 'string', 'max:255'],
            'destination' => [...$presence, 'string', 'max:255'],
            'description' => [...$presence, 'string', 'max:16383'],
            'indice_popularite' => [...$presence, 'integer', 'between:0,4294967295'],
            'prix' => [...$presence, ...$prix],
            'prix_promo' => ['nullable', ...$prix],
        ];
    }

    public function donnees(): DonneesResidenceData
    {
        return DonneesResidenceData::depuisDonneesValidees($this->validated());
    }
}
