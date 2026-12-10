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
            'id' => $this->id,
            'nom' => $this->nom,
            'destination' => $this->destination,
            'indice_popularite' => $this->indice_popularite,
            'prix' => $this->prix,
            'prix_promo' => $this->prix_promo,
            'stock_total' => (int) $this->stock_total,
        ];
    }
}
