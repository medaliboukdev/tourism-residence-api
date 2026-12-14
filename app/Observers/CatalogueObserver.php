<?php

namespace App\Observers;

use App\Models\Hebergement;
use App\Models\Residence;
use App\Services\CacheListeResidencesService;

final class CatalogueObserver
{
    public function __construct(private readonly CacheListeResidencesService $cache) {}

    public function saved(Residence|Hebergement $model): void
    {
        $this->cache->invaliderApresCommit();
    }

    public function deleted(Residence|Hebergement $model): void
    {
        $this->cache->invaliderApresCommit();
    }
}
