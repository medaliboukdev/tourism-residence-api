<?php

namespace App\Http\Resources;

use App\Models\Residence;
use Illuminate\Http\Request;

/** @mixin Residence */
class ResidenceDetailResource extends ResidenceResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            /**
             * Présentation de la résidence et de ses équipements.
             *
             * @example Résidence avec piscine et accès direct au lac.
             */
            'description' => $this->description,
            /**
             * Hébergements proposés par la résidence, y compris ceux dont le stock est nul.
             *
             * @example [{"id":34,"nom":"Cottage familial","type":"cottage","stock":3,"capacite_maximale":4,"photos":[{"id":56,"url":"https://example.com/photos/cottage.jpg"}]}]
             */
            'hebergements' => HebergementResource::collection($this->hebergements),
        ];
    }
}
