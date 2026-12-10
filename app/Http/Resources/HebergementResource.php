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
            'id' => $this->id,
            'nom' => $this->nom,
            'type' => $this->type,
            'stock' => $this->stock,
            'capacite_maximale' => $this->capacite_maximale,
            /** @var list<string> */
            'urls_photos' => $this->photos->pluck('url')->all(),
        ];
    }
}
