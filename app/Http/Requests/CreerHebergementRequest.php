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
            /**
             * Nom de l’hébergement affiché sur la fiche de la résidence.
             *
             * @example Cottage familial
             */
            'nom' => [...$presence, 'string', 'max:255'],
            /**
             * Code utilisé par le filtre `type_hebergement`. Utilisez des lettres minuscules et des chiffres, avec des tirets entre les mots.
             *
             * @example cottage
             */
            'type' => [...$presence, 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            /**
             * Nombre de logements disponibles pour cet hébergement. Zéro indique une rupture de stock.
             *
             * @example 3
             */
            'stock' => [...$presence, 'integer', 'between:0,4294967295'],
            /**
             * Nombre maximal de personnes que peut accueillir un seul logement.
             *
             * @example 4
             */
            'capacite_maximale' => [...$presence, 'integer', 'between:1,65535'],
            /**
             * Liste ordonnée des photos. En modification, omettez ce champ pour les conserver ou envoyez `[]` pour toutes les retirer.
             *
             * @example ["https://example.com/photos/cottage.jpg"]
             */
            'urls_photos' => ['array', 'list'],
            /**
             * Adresse HTTP ou HTTPS d’une photo de l’hébergement.
             *
             * @example https://example.com/photos/cottage.jpg
             */
            'urls_photos.*' => ['required', 'string', 'url:http,https', 'max:2048'],
        ];
    }

    public function donnees(): DonneesHebergementData
    {
        return DonneesHebergementData::depuisDonneesValidees($this->validated());
    }
}
