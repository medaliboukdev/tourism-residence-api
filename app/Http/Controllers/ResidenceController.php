<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreerResidenceRequest;
use App\Http\Requests\ModifierResidenceRequest;
use App\Http\Requests\RechercheResidenceRequest;
use App\Http\Resources\ResidenceDetailResource;
use App\Http\Resources\ResidenceResource;
use App\Models\Residence;
use App\Services\GestionResidencesService;
use App\Services\ListerResidencesService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ResidenceController extends Controller
{
    public function __construct(private readonly GestionResidencesService $residences) {}

    public function index(RechercheResidenceRequest $request, ListerResidencesService $listerResidences): AnonymousResourceCollection
    {
        return ResidenceResource::collection($listerResidences->executer($request->validated()));
    }

    public function show(Residence $residence): ResidenceDetailResource
    {
        return new ResidenceDetailResource($this->residences->chargerDetail($residence));
    }

    public function store(CreerResidenceRequest $request): ResidenceDetailResource
    {
        $residence = $this->residences->creer($request->donnees());

        /** @status 201 */
        return new ResidenceDetailResource($residence);
    }

    public function update(ModifierResidenceRequest $request, Residence $residence): ResidenceDetailResource
    {
        return new ResidenceDetailResource($this->residences->modifier($residence, $request->donnees()));
    }

    public function destroy(Residence $residence): Response
    {
        $this->residences->supprimer($residence);

        return response()->noContent();
    }
}
