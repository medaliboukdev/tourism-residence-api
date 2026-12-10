<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreerHebergementRequest;
use App\Http\Requests\ModifierHebergementRequest;
use App\Http\Resources\HebergementResource;
use App\Models\Hebergement;
use App\Models\Residence;
use App\Services\GestionHebergementsService;

class HebergementController extends Controller
{
    public function __construct(private readonly GestionHebergementsService $hebergements) {}

    public function store(CreerHebergementRequest $request, Residence $residence): HebergementResource
    {
        $hebergement = $this->hebergements->creer($residence, $request->donnees());

        /** @status 201 */
        return new HebergementResource($hebergement);
    }

    public function update(ModifierHebergementRequest $request, Residence $residence, Hebergement $hebergement): HebergementResource
    {
        return new HebergementResource($this->hebergements->modifier($residence, $hebergement, $request->donnees()));
    }
}
