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
            'description' => $this->description,
            'hebergements' => HebergementResource::collection($this->hebergements),
        ];
    }
}
