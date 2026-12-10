<?php

namespace App\Services;

use App\Data\CriteresRechercheResidenceData;
use App\Enums\TriResidenceEnum;
use App\Models\Residence;
use App\Queries\RechercheResidencesQuery;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListerResidencesService
{
    public function __construct(
        private readonly RechercheResidencesQuery $recherche,
        private readonly CacheListeResidencesService $cache,
    ) {}

    /**
     * @param  array<string, mixed>  $filtres  Les paramètres de recherche validés.
     * @return LengthAwarePaginator<int, Residence>
     */
    public function executer(array $filtres): LengthAwarePaginator
    {
        $criteres = new CriteresRechercheResidenceData(
            nom: $filtres['nom'] ?? null,
            destination: $filtres['destination'] ?? null,
            typeHebergement: $filtres['type_hebergement'] ?? null,
            tri: isset($filtres['sort']) ? TriResidenceEnum::from($filtres['sort']) : TriResidenceEnum::Popularite,
            direction: $filtres['direction'] ?? 'desc',
            page: (int) ($filtres['page'] ?? 1),
            parPage: (int) ($filtres['per_page'] ?? CriteresRechercheResidenceData::PAR_PAGE_PAR_DEFAUT),
        );

        if (! $criteres->estPageParDefaut()) {
            return $this->paginer($criteres)->appends($filtres);
        }

        $liste = $this->cache->obtenir(function () use ($criteres): array {
            $page = $this->paginer($criteres);

            return ['residences' => $page->items(), 'total' => $page->total()];
        });

        return (new LengthAwarePaginator($liste['residences'], $liste['total'], $criteres->parPage, $criteres->page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]))->appends($filtres);
    }

    /** @return LengthAwarePaginator<int, Residence> */
    private function paginer(CriteresRechercheResidenceData $criteres): LengthAwarePaginator
    {
        return $this->recherche->query($criteres)->paginate(perPage: $criteres->parPage, page: $criteres->page);
    }
}
