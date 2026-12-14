<?php

namespace Tests\Feature;

use App\Models\Hebergement;
use App\Models\PhotoHebergement;
use App\Models\Residence;
use Tests\Concerns\RefreshMySqlTestDatabase;
use Tests\TestCase;

class ResidenceShowTest extends TestCase
{
    use RefreshMySqlTestDatabase;

    public function test_it_returns_the_residence_with_its_accommodations_and_photo_urls(): void
    {
        $residence = Residence::factory()->create([
            'nom' => 'Les Terrasses du Lac',
            'destination' => 'Évian-les-Bains',
            'description' => 'Une résidence au bord du Léman.',
            'indice_popularite' => 85,
            'prix' => '129.90',
            'prix_promo' => '99.90',
        ]);

        $cottage = Hebergement::factory()->for($residence)->create([
            'nom' => 'Cottage des Pins',
            'type' => 'cottage',
            'stock' => 3,
            'capacite_maximale' => 4,
        ]);
        $studio = Hebergement::factory()->for($residence)->create([
            'nom' => 'Studio Belvédère',
            'type' => 'special',
            'stock' => 4,
            'capacite_maximale' => 2,
        ]);

        $photos = $cottage->photos()->createMany([
            ['url' => 'https://example.test/photos/exterieur.jpg'],
            ['url' => 'https://example.test/photos/interieur.jpg'],
        ]);
        PhotoHebergement::factory()->create();

        $this->expectsDatabaseQueryCount(3);

        $this->getJson('/api/residences/'.$residence->id)
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $residence->id,
                'nom' => 'Les Terrasses du Lac',
                'destination' => 'Évian-les-Bains',
                'indice_popularite' => 85,
                'prix' => '129.90',
                'prix_promo' => '99.90',
                'stock_total' => 7,
                'description' => 'Une résidence au bord du Léman.',
                'hebergements' => [
                    [
                        'id' => $cottage->id,
                        'nom' => 'Cottage des Pins',
                        'type' => 'cottage',
                        'stock' => 3,
                        'capacite_maximale' => 4,
                        'photos' => [
                            ['id' => $photos[0]->id, 'url' => 'https://example.test/photos/exterieur.jpg'],
                            ['id' => $photos[1]->id, 'url' => 'https://example.test/photos/interieur.jpg'],
                        ],
                    ],
                    [
                        'id' => $studio->id,
                        'nom' => 'Studio Belvédère',
                        'type' => 'special',
                        'stock' => 4,
                        'capacite_maximale' => 2,
                        'photos' => [],
                    ],
                ],
            ]]);
    }

    public function test_it_returns_zero_stock_and_an_empty_list_for_a_residence_without_accommodations(): void
    {
        $residence = Residence::factory()->create(['prix_promo' => null]);

        $this->getJson('/api/residences/'.$residence->id)
            ->assertOk()
            ->assertJsonPath('data.prix_promo', null)
            ->assertJsonPath('data.stock_total', 0)
            ->assertJsonPath('data.hebergements', []);
    }

    public function test_it_returns_a_json_not_found_response_for_an_unknown_residence(): void
    {
        $this->get('/api/residences/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Résidence introuvable.']);
    }

    public function test_it_rejects_an_identifier_that_only_starts_with_an_existing_id(): void
    {
        $residence = Residence::factory()->create();

        $this->getJson('/api/residences/'.$residence->id.'abc')->assertNotFound();
    }
}
