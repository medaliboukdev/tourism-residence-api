<?php

namespace Database\Seeders;

use App\Models\Residence;
use App\Services\CacheListeResidencesService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CatalogueDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PHOTO_COTTAGE = 'https://images.pexels.com/photos/7953140/pexels-photo-7953140.jpeg?w=1200';

    private const PHOTO_CHALET = 'https://images.pexels.com/photos/6506309/pexels-photo-6506309.jpeg?w=1200';

    private const PHOTO_CHAMBRE = 'https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg?w=1200';

    private const PHOTO_SUITE = 'https://images.pexels.com/photos/164595/pexels-photo-164595.jpeg?w=1200';

    public function run(CacheListeResidencesService $cache): void
    {
        Cache::store('database')->lock('catalogue-demo', 300)->block(10, function (): void {
            DB::transaction(function (): void {
                foreach ($this->catalogue() as $donnees) {
                    $this->insererResidence($donnees);
                }
            });
        });

        $cache->invaliderApresCommit();
    }

    /** @param array<string, mixed> $donnees */
    private function insererResidence(array $donnees): void
    {
        $hebergements = $donnees['hebergements'];
        unset($donnees['hebergements']);

        $residence = Residence::query()->firstOrCreate([
            'nom' => $donnees['nom'],
            'destination' => $donnees['destination'],
        ], $donnees);

        if (! $residence->wasRecentlyCreated) {
            return;
        }

        foreach ($hebergements as $attributs) {
            $photos = $attributs['photos'];
            unset($attributs['photos']);

            $hebergement = $residence->hebergements()->create($attributs);
            $hebergement->photos()->createMany(array_map(static fn (string $url): array => ['url' => $url], $photos));
        }
    }

    /** @return list<array<string, mixed>> */
    private function catalogue(): array
    {
        return [
            [
                'nom' => 'Les Terrasses d’Ormeval',
                'destination' => 'Évian-les-Bains',
                'description' => 'Au-dessus du Léman, la résidence propose des séjours au calme à proximité des thermes et du port.',
                'indice_popularite' => 92,
                'prix' => '139.90',
                'prix_promo' => '119.90',
                'hebergements' => [
                    [
                        'nom' => 'Cottage du Lac',
                        'type' => 'cottage',
                        'stock' => 0,
                        'capacite_maximale' => 4,
                        'photos' => [self::PHOTO_COTTAGE, self::PHOTO_CHAMBRE],
                    ],
                    [
                        'nom' => 'Studio Belvédère',
                        'type' => 'special',
                        'stock' => 5,
                        'capacite_maximale' => 2,
                        'photos' => [self::PHOTO_SUITE],
                    ],
                ],
            ],
            [
                'nom' => 'Les Terrasses des Aulnes',
                'destination' => 'Annecy',
                'description' => 'Une résidence à deux pas du lac et des pistes cyclables, pour des séjours en famille ou en couple.',
                'indice_popularite' => 92,
                'prix' => '119.00',
                'prix_promo' => null,
                'hebergements' => [
                    [
                        'nom' => 'Cottage des Roseaux',
                        'type' => 'cottage',
                        'stock' => 7,
                        'capacite_maximale' => 6,
                        'photos' => [self::PHOTO_COTTAGE],
                    ],
                    [
                        'nom' => 'Suite du Canal',
                        'type' => 'special',
                        'stock' => 2,
                        'capacite_maximale' => 4,
                        'photos' => [self::PHOTO_SUITE],
                    ],
                ],
            ],
            [
                'nom' => 'Villa des Arcades Bleues',
                'destination' => 'Annecy',
                'description' => 'Une petite résidence au cœur de la vieille ville, près des marchés et des canaux.',
                'indice_popularite' => 74,
                'prix' => '189.00',
                'prix_promo' => '159.00',
                'hebergements' => [
                    [
                        'nom' => 'Appartement des Arcades',
                        'type' => 'special',
                        'stock' => 0,
                        'capacite_maximale' => 4,
                        'photos' => [],
                    ],
                ],
            ],
            [
                'nom' => 'Les Refuges du Tyrol',
                'destination' => 'Innsbruck',
                'description' => 'Des hébergements au pied des Alpes tyroliennes, proches des sentiers et des remontées mécaniques.',
                'indice_popularite' => 85,
                'prix' => '109.90',
                'prix_promo' => '99.90',
                'hebergements' => [
                    [
                        'nom' => 'Chalet Edelweiss',
                        'type' => 'cottage',
                        'stock' => 4,
                        'capacite_maximale' => 4,
                        'photos' => [self::PHOTO_CHALET, self::PHOTO_CHAMBRE],
                    ],
                    [
                        'nom' => 'Studio Nordkette',
                        'type' => 'special',
                        'stock' => 8,
                        'capacite_maximale' => 2,
                        'photos' => [self::PHOTO_CHAMBRE],
                    ],
                ],
            ],
            [
                'nom' => 'Les Jardins de l’Atlantique',
                'destination' => 'Cascais',
                'description' => 'Des hébergements autour d’un jardin, à quelques minutes à pied de la promenade du littoral.',
                'indice_popularite' => 81,
                'prix' => '159.50',
                'prix_promo' => null,
                'hebergements' => [
                    [
                        'nom' => 'Cottage des Tamaris',
                        'type' => 'cottage',
                        'stock' => 3,
                        'capacite_maximale' => 4,
                        'photos' => [self::PHOTO_CHAMBRE],
                    ],
                    [
                        'nom' => 'Suite Terrasse',
                        'type' => 'special',
                        'stock' => 10,
                        'capacite_maximale' => 4,
                        'photos' => [self::PHOTO_SUITE, self::PHOTO_CHAMBRE],
                    ],
                ],
            ],
            [
                'nom' => 'Les Balcons de l’Alfama',
                'destination' => 'Lisbonne',
                'description' => 'Des studios pour découvrir Lisbonne à pied, entre les ruelles d’Alfama et les quais du Tage.',
                'indice_popularite' => 78,
                'prix' => '119.00',
                'prix_promo' => null,
                'hebergements' => [
                    [
                        'nom' => 'Studio Azulejo',
                        'type' => 'special',
                        'stock' => 13,
                        'capacite_maximale' => 3,
                        'photos' => [self::PHOTO_SUITE],
                    ],
                ],
            ],
            [
                'nom' => 'Les Chalets de Cimebrune',
                'destination' => 'Cortina d’Ampezzo',
                'description' => 'Une résidence de montagne située à proximité des itinéraires de randonnée des Dolomites.',
                'indice_popularite' => 65,
                'prix' => '99.90',
                'prix_promo' => null,
                'hebergements' => [
                    [
                        'nom' => 'Chalet des Mélèzes',
                        'type' => 'cottage',
                        'stock' => 3,
                        'capacite_maximale' => 5,
                        'photos' => [self::PHOTO_CHALET],
                    ],
                ],
            ],
        ];
    }
}
