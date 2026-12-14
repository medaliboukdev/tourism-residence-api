<?php

namespace Tests\Feature;

use App\Models\Hebergement;
use App\Models\Residence;
use Tests\Concerns\RefreshMySqlTestDatabase;
use Tests\TestCase;

class CatalogueWriteTest extends TestCase
{
    use RefreshMySqlTestDatabase;

    public function test_it_creates_and_partially_updates_a_residence(): void
    {
        $id = $this->postJson('/api/residences', [
            'nom' => 'Les Terrasses du Lac',
            'destination' => 'Évian-les-Bains',
            'description' => 'Une résidence au bord du Léman.',
            'indice_popularite' => 85,
            'prix' => '129.90',
            'prix_promo' => '99.90',
        ])->assertCreated()
            ->assertJsonPath('data.stock_total', 0)
            ->assertJsonPath('data.hebergements', [])
            ->json('data.id');

        $this->patchJson('/api/residences/'.$id, ['indice_popularite' => '0'])
            ->assertOk()
            ->assertJsonPath('data.indice_popularite', 0)
            ->assertJsonPath('data.prix_promo', '99.90');

        $this->patchJson('/api/residences/'.$id, ['prix_promo' => null, 'stock_total' => 999])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Les Terrasses du Lac')
            ->assertJsonPath('data.prix', '129.90')
            ->assertJsonPath('data.prix_promo', null)
            ->assertJsonPath('data.stock_total', 0);

        $this->assertDatabaseHas('residences', ['id' => $id, 'prix_promo' => null]);
    }

    public function test_it_validates_required_fields_and_database_ranges(): void
    {
        $this->postJson('/api/residences', ['prix' => '100000000.00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'destination', 'description', 'indice_popularite', 'prix']);

        $residence = Residence::factory()->create();

        $this->patchJson('/api/residences/'.$residence->id, ['nom' => null, 'prix' => '1.001'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'prix']);

        $this->postJson('/api/residences/'.$residence->id.'/hebergements', [
            'nom' => 'Cottage du Lac',
            'type' => 'Cottage',
            'stock' => -1,
            'capacite_maximale' => 0,
            'urls_photos' => ['ftp://example.test/photo.jpg'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'stock', 'capacite_maximale', 'urls_photos.0']);

        $this->assertDatabaseCount('hebergements', 0);
    }

    public function test_it_creates_an_accommodation_and_can_preserve_replace_or_clear_its_photos(): void
    {
        $residence = Residence::factory()->create();
        $collection = '/api/residences/'.$residence->id.'/hebergements';
        $photos = ['https://example.test/facade.jpg', 'https://example.test/salon.jpg'];

        $creation = $this->postJson($collection, [
            'nom' => 'Cottage du Lac',
            'type' => 'eco-lodge',
            'stock' => 5,
            'capacite_maximale' => 4,
            'urls_photos' => $photos,
        ])->assertCreated()
            ->assertJsonMissingPath('data.urls_photos')
            ->assertJsonPath('data.photos.*.url', $photos)
            ->assertJsonStructure(['data' => ['photos' => ['*' => ['id', 'url']]]]);

        $id = $creation->json('data.id');

        $this->patchJson($collection.'/'.$id, ['stock' => 0])
            ->assertOk()
            ->assertJsonPath('data.stock', 0)
            ->assertJsonPath('data.photos', $creation->json('data.photos'));

        $this->patchJson($collection.'/'.$id, ['stock' => 99, 'urls_photos' => ['bad-url']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('urls_photos.0');

        $this->patchJson($collection.'/'.$id, ['urls_photos' => ['https://example.test/nouvelle.jpg']])
            ->assertOk()
            ->assertJsonMissingPath('data.urls_photos')
            ->assertJsonPath('data.photos.*.url', ['https://example.test/nouvelle.jpg']);

        $this->patchJson($collection.'/'.$id, ['urls_photos' => []])
            ->assertOk()
            ->assertJsonPath('data.photos', []);

        $this->getJson('/api/residences/'.$residence->id)
            ->assertOk()
            ->assertJsonPath('data.stock_total', 0)
            ->assertJsonPath('data.hebergements.0.photos', []);

        $this->assertDatabaseCount('photos_hebergement', 0);
    }

    public function test_it_rejects_missing_residences_and_accommodations_from_another_residence(): void
    {
        $residence = Residence::factory()->create();
        $hebergement = Hebergement::factory()->create(['stock' => 5]);

        $this->patchJson('/api/residences/999999', ['nom' => 'Absent'])->assertNotFound();
        $this->postJson('/api/residences/999999/hebergements')->assertNotFound();
        $this->patchJson('/api/residences/'.$residence->id.'/hebergements/'.$hebergement->id, ['stock' => 0])
            ->assertNotFound();

        $this->assertDatabaseHas('hebergements', ['id' => $hebergement->id, 'stock' => 5]);
    }

    public function test_catalogue_writes_are_forbidden_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->postJson('/api/residences')->assertForbidden();
    }
}
