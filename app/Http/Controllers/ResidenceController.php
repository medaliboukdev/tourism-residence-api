<?php

namespace App\Http\Controllers;

use App\Data\CriteresRechercheResidence;
use App\Enums\TriResidence;
use App\Http\Requests\RechercheResidenceRequest;
use App\Http\Resources\ResidenceDetailResource;
use App\Http\Resources\ResidenceResource;
use App\Models\Residence;
use App\Queries\RechercheResidences;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ResidenceController extends Controller
{
    public function index(RechercheResidenceRequest $request, RechercheResidences $recherche): AnonymousResourceCollection
    {
        $filtres = $request->validated();
        $criteres = new CriteresRechercheResidence(
            nom: $filtres['nom'] ?? null,
            destination: $filtres['destination'] ?? null,
            typeHebergement: $filtres['type_hebergement'] ?? null,
            tri: isset($filtres['sort']) ? TriResidence::from($filtres['sort']) : TriResidence::Popularite,
            direction: $filtres['direction'] ?? 'desc',
            page: (int) ($filtres['page'] ?? 1),
            parPage: (int) ($filtres['per_page'] ?? CriteresRechercheResidence::PAR_PAGE_PAR_DEFAUT),
        );

        $residences = $recherche->query($criteres)
            ->paginate(perPage: $criteres->parPage, page: $criteres->page)
            ->appends($filtres);

        return ResidenceResource::collection($residences);
    }

    public function show(Residence $residence): ResidenceDetailResource
    {
        $residence->load([
            'hebergements' => static fn (HasMany $hebergements) => $hebergements->orderBy('id'),
            'hebergements.photos',
        ]);
        $residence->setAttribute('stock_total', $residence->hebergements->sum('stock'));

        return new ResidenceDetailResource($residence);
    }
}
