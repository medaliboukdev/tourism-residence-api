<?php

namespace App\Services;

use App\Data\DonneesResidence;
use App\Models\Residence;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class GestionResidences
{
    public function chargerDetail(Residence $residence): Residence
    {
        $residence->load([
            'hebergements' => static fn (HasMany $hebergements) => $hebergements->orderBy('id'),
            'hebergements.photos',
        ]);
        $residence->stock_total = $residence->hebergements->sum('stock');

        return $residence;
    }

    public function creer(DonneesResidence $donnees): Residence
    {
        return $this->chargerDetail(Residence::query()->create($donnees->attributs()));
    }

    public function modifier(Residence $residence, DonneesResidence $donnees): Residence
    {
        $residence->update($donnees->attributs());

        return $this->chargerDetail($residence);
    }
}
