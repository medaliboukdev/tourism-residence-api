<?php

namespace App\Services;

use App\Data\CriteresRechercheResidence;
use App\Enums\TriResidence;
use App\Models\Residence;
use App\Queries\RechercheResidences;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListerResidences
{
    public function __construct(private readonly RechercheResidences $recherche) {}

    /**
     * @param  array<string, mixed>  $filtres  Les paramètres de recherche validés.
     * @return LengthAwarePaginator<int, Residence>
     */
    public function executer(array $filtres): LengthAwarePaginator
    {
        $criteres = new CriteresRechercheResidence(
            nom: $filtres['nom'] ?? null,
            destination: $filtres['destination'] ?? null,
            typeHebergement: $filtres['type_hebergement'] ?? null,
            tri: isset($filtres['sort']) ? TriResidence::from($filtres['sort']) : TriResidence::Popularite,
            direction: $filtres['direction'] ?? 'desc',
            page: (int) ($filtres['page'] ?? 1),
            parPage: (int) ($filtres['per_page'] ?? CriteresRechercheResidence::PAR_PAGE_PAR_DEFAUT),
        );

        return $this->recherche->query($criteres)
            ->paginate(perPage: $criteres->parPage, page: $criteres->page)
            ->appends($filtres);
    }
}
