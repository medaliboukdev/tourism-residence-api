<?php

namespace App\Http\Resources;

use App\Models\PhotoHebergement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PhotoHebergement */
class PhotoHebergementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            /**
             * Identifiant à utiliser pour retirer cette photo de l’hébergement.
             *
             * @example 56
             */
            'id' => $this->id,
            /**
             * Adresse de l’image à afficher pour cet hébergement.
             *
             * @example https://example.com/photos/cottage.jpg
             */
            'url' => $this->url,
        ];
    }
}
