<?php

namespace App\Data;

use App\Enums\TriResidenceEnum;

final readonly class CriteresRechercheResidenceData
{
    public const PAR_PAGE_PAR_DEFAUT = 15;

    public const PAR_PAGE_MAX = 100;

    public const PAGE_MAX = 2147483647;

    /** @param 'asc'|'desc' $direction */
    public function __construct(
        public ?string $nom,
        public ?string $destination,
        public ?string $typeHebergement,
        public TriResidenceEnum $tri,
        public string $direction,
        public int $page,
        public int $parPage,
    ) {}

    public function estPageParDefaut(): bool
    {
        return $this->nom === null
            && $this->destination === null
            && $this->typeHebergement === null
            && $this->tri === TriResidenceEnum::Popularite
            && $this->direction === 'desc'
            && $this->page === 1
            && $this->parPage === self::PAR_PAGE_PAR_DEFAUT;
    }
}
