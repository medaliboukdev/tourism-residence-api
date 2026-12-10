<?php

namespace App\Data;

use App\Enums\TriResidence;

final readonly class CriteresRechercheResidence
{
    public const PAR_PAGE_PAR_DEFAUT = 15;

    public const PAR_PAGE_MAX = 100;

    public const PAGE_MAX = 2147483647;

    /** @param 'asc'|'desc' $direction */
    public function __construct(
        public ?string $nom,
        public ?string $destination,
        public ?string $typeHebergement,
        public TriResidence $tri,
        public string $direction,
        public int $page,
        public int $parPage,
    ) {}
}
