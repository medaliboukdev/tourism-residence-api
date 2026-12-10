<?php

namespace App\Http\Requests;

use App\Data\DonneesHebergementData;
use Illuminate\Foundation\Http\FormRequest;

class CreerHebergementRequest extends FormRequest
{
    protected const PRESENCE = ['required'];

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $presence = static::PRESENCE;

        return [
            'nom' => [...$presence, 'string', 'max:255'],
            'type' => [...$presence, 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'stock' => [...$presence, 'integer', 'between:0,4294967295'],
            'capacite_maximale' => [...$presence, 'integer', 'between:1,65535'],
            'urls_photos' => ['array', 'list'],
            'urls_photos.*' => ['required', 'string', 'url:http,https', 'max:2048'],
        ];
    }

    public function donnees(): DonneesHebergementData
    {
        return DonneesHebergementData::depuisDonneesValidees($this->validated());
    }
}
