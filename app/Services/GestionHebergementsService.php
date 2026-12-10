<?php

namespace App\Services;

use App\Data\DonneesHebergementData;
use App\Models\Hebergement;
use App\Models\Residence;
use Illuminate\Support\Facades\DB;

final class GestionHebergementsService
{
    public function __construct(private readonly CacheListeResidencesService $cache) {}

    public function creer(Residence $residence, DonneesHebergementData $donnees): Hebergement
    {
        return DB::transaction(function () use ($residence, $donnees): Hebergement {
            $hebergement = $residence->hebergements()->create($donnees->attributs());
            $this->ajouterPhotos($hebergement, $donnees->urlsPhotos ?? []);
            $this->cache->invaliderApresCommit();

            return $hebergement->load('photos');
        });
    }

    public function modifier(Residence $residence, Hebergement $hebergement, DonneesHebergementData $donnees): Hebergement
    {
        return DB::transaction(function () use ($residence, $hebergement, $donnees): Hebergement {
            $hebergement = $residence->hebergements()->lockForUpdate()->findOrFail($hebergement->getKey());
            $hebergement->update($donnees->attributs());

            if ($donnees->urlsPhotos !== null) {
                $hebergement->photos()->delete();
                $this->ajouterPhotos($hebergement, $donnees->urlsPhotos);
            }

            $this->cache->invaliderApresCommit();

            return $hebergement->load('photos');
        });
    }

    /** @param list<string> $urls */
    private function ajouterPhotos(Hebergement $hebergement, array $urls): void
    {
        $hebergement->photos()->createMany(array_map(static fn (string $url): array => ['url' => $url], $urls));
    }
}
