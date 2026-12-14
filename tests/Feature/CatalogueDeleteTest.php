<?php

namespace Tests\Feature;

use App\Models\Hebergement;
use App\Models\PhotoHebergement;
use App\Models\Residence;
use Tests\Concerns\RefreshMySqlTestDatabase;
use Tests\TestCase;

class CatalogueDeleteTest extends TestCase
{
    use RefreshMySqlTestDatabase;

    public function test_deleting_a_residence_removes_its_children_and_refreshes_the_cached_total(): void
    {
        $photo = PhotoHebergement::factory()->create();
        $hebergement = $photo->hebergement;
        $residence = $hebergement->residence;
        $url = '/api/residences/'.$residence->id;

        $this->getJson('/api/residences')->assertJsonPath('meta.total', 1);
        $this->deleteJson($url)->assertNoContent();
        $this->assertModelMissing($residence);
        $this->assertModelMissing($hebergement);
        $this->assertModelMissing($photo);
        $this->getJson('/api/residences')->assertJsonPath('meta.total', 0);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_deleting_an_accommodation_removes_its_photos_and_refreshes_stock(): void
    {
        $residence = Residence::factory()->create();
        $hebergement = Hebergement::factory()->for($residence)->create(['stock' => 3]);
        $photo = PhotoHebergement::factory()->for($hebergement)->create();
        $url = "/api/residences/{$residence->id}/hebergements/{$hebergement->id}";

        $this->getJson('/api/residences')->assertJsonPath('data.0.stock_total', 3);
        $this->deleteJson($url)->assertNoContent();
        $this->assertModelMissing($hebergement);
        $this->assertModelMissing($photo);
        $this->getJson('/api/residences')->assertJsonPath('data.0.stock_total', 0);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_only_the_requested_photo_is_removed_even_if_urls_match(): void
    {
        $hebergement = Hebergement::factory()->create();
        [$photo, $autre] = PhotoHebergement::factory()->count(2)->for($hebergement)
            ->create(['url' => 'https://example.test/photo.jpg']);
        $detail = '/api/residences/'.$hebergement->residence_id;
        $url = "{$detail}/hebergements/{$hebergement->id}/photos/{$photo->id}";

        $this->deleteJson($url)->assertNoContent();
        $this->assertModelMissing($photo);
        $this->getJson($detail)->assertOk()
            ->assertJsonPath('data.hebergements.0.photos', [['id' => $autre->id, 'url' => $autre->url]]);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_nested_deletions_require_the_correct_parents(): void
    {
        $photo = PhotoHebergement::factory()->create();
        $hebergement = $photo->hebergement;
        $autre = Hebergement::factory()->create();
        $collection = "/api/residences/{$autre->residence_id}/hebergements";

        $this->deleteJson("{$collection}/{$hebergement->id}")->assertNotFound();
        $this->deleteJson("{$collection}/{$hebergement->id}/photos/{$photo->id}")->assertNotFound();
        $this->deleteJson("{$collection}/{$autre->id}/photos/{$photo->id}")->assertNotFound();
        $this->assertModelExists($hebergement);
        $this->assertModelExists($photo);
    }

    public function test_production_rejects_all_three_deletions(): void
    {
        $photo = PhotoHebergement::factory()->create();
        $residence = '/api/residences/'.$photo->hebergement->residence_id;
        $hebergement = "{$residence}/hebergements/{$photo->hebergement_id}";
        $this->app->instance('env', 'production');

        $this->deleteJson($residence)->assertForbidden();
        $this->deleteJson($hebergement)->assertForbidden();
        $this->deleteJson("{$hebergement}/photos/{$photo->id}")->assertForbidden();
        $this->assertModelExists($photo);
    }
}
