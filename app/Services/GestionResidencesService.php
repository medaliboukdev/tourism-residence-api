<?php

namespace App\Services;

use App\Data\DonneesResidenceData;
use App\Models\Residence;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class GestionResidencesService
{
    public function __construct(private readonly CacheListeResidencesService $cache) {}

    public function chargerDetail(Residence $residence): Residence
    {
        $residence->load([
            'hebergements' => static fn (HasMany $hebergements) => $hebergements->orderBy('id'),
            'hebergements.photos',
        ]);
        $residence->stock_total = $residence->hebergements->sum('stock');

        return $residence;
    }

    public function creer(DonneesResidenceData $donnees): Residence
    {
        $residence = Residence::query()->create($donnees->attributs());
        $this->cache->invaliderApresCommit();

        return $this->chargerDetail($residence);
    }

    public function modifier(Residence $residence, DonneesResidenceData $donnees): Residence
    {
        $residence->update($donnees->attributs());
        $this->cache->invaliderApresCommit();

        return $this->chargerDetail($residence);
    }
}
