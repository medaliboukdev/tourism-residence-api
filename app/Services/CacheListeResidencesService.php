<?php

namespace App\Services;

use App\Models\Residence;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CacheListeResidencesService
{
    private const CLE = 'catalogue:residences:page-1';

    private const DUREE_SECONDES = 60;

    /**
     * @param  Closure(): array{residences: list<Residence>, total: int}  $charger
     * @return array{residences: list<Residence>, total: int}
     */
    public function obtenir(Closure $charger): array
    {
        return Cache::remember(self::CLE, self::DUREE_SECONDES, $charger);
    }

    public function invaliderApresCommit(): void
    {
        DB::afterCommit(static fn () => Cache::forget(self::CLE));
    }
}
