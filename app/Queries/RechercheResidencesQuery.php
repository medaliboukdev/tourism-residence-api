<?php

namespace App\Queries;

use App\Data\CriteresRechercheResidenceData;
use App\Models\Residence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class RechercheResidencesQuery
{
    /** @return Builder<Residence> */
    public function query(CriteresRechercheResidenceData $criteres): Builder
    {
        $residences = Residence::query()
            ->select(['id', 'nom', 'destination', 'indice_popularite', 'prix', 'prix_promo'])
            ->withAggregate('hebergements as stock_total', DB::raw('COALESCE(SUM(stock), 0)'));

        if ($criteres->nom !== null) {
            $residences->whereRaw("nom LIKE ? ESCAPE '!'", [$this->motif($criteres->nom)]);
        }

        if ($criteres->destination !== null) {
            $residences->whereRaw("destination LIKE ? ESCAPE '!'", [$this->motif($criteres->destination)]);
        }

        if ($criteres->typeHebergement !== null) {
            $residences->whereHas('hebergements', static fn (Builder $hebergements) => $hebergements->where('type', $criteres->typeHebergement));
        }

        return $residences->orderBy($criteres->tri->colonne(), $criteres->direction)->orderBy('id');
    }

    private function motif(string $texte): string
    {
        return '%'.strtr($texte, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
