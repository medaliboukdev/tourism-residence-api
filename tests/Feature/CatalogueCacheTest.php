<?php

namespace Tests\Feature;

use App\Models\Hebergement;
use App\Models\Residence;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshMySqlTestDatabase;
use Tests\TestCase;

class CatalogueCacheTest extends TestCase
{
    use RefreshMySqlTestDatabase;

    public function test_the_default_page_and_total_are_cached_but_filtered_requests_query_mysql(): void
    {
        Residence::factory()->count(16)->create(['nom' => 'Les Terrasses']);

        DB::enableQueryLog();

        $this->getJson('/api/residences')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16);
        $this->assertCount(2, DB::getQueryLog());
        DB::flushQueryLog();

        $this->getJson('http://catalogue.test/api/residences?sort=popularite&per_page=15')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('links.next', 'http://catalogue.test/api/residences?sort=popularite&per_page=15&page=2');
        $this->assertSame([], DB::getQueryLog());

        $this->getJson('/api/residences?nom=Terrasses')
            ->assertOk()
            ->assertJsonPath('meta.total', 16);
        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_catalogue_writes_refresh_the_cached_total_and_stock(): void
    {
        $this->getJson('/api/residences')->assertOk()->assertJsonPath('meta.total', 0);

        $residence = $this->postJson('/api/residences', [
            'nom' => 'Les Terrasses',
            'destination' => 'Annecy',
            'description' => 'Au bord du lac',
            'indice_popularite' => 50,
            'prix' => '110.00',
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/residences')->assertOk()->assertJsonPath('meta.total', 1);

        $hebergements = '/api/residences/'.$residence.'/hebergements';
        $hebergement = $this->postJson($hebergements, [
            'nom' => 'Cottage',
            'type' => 'cottage',
            'stock' => 4,
            'capacite_maximale' => 2,
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/residences')->assertOk()->assertJsonPath('data.0.stock_total', 4);
        $this->patchJson($hebergements.'/'.$hebergement, ['stock' => 2])->assertOk();
        $this->getJson('/api/residences')->assertOk()->assertJsonPath('data.0.stock_total', 2);
        $this->patchJson('/api/residences/'.$residence, ['prix' => '90.00'])->assertOk();
        $this->getJson('/api/residences')->assertOk()->assertJsonPath('data.0.prix', '90.00');
    }

    public function test_direct_model_writes_refresh_the_list_only_after_commit(): void
    {
        $residence = Residence::factory()->create();
        $hebergement = Hebergement::factory()->for($residence)->create(['stock' => 3]);
        $this->getJson('/api/residences')->assertJsonPath('data.0.stock_total', 3);

        DB::transaction(function () use ($hebergement): void {
            $hebergement->update(['stock' => 7]);
            $this->getJson('/api/residences')->assertJsonPath('data.0.stock_total', 3);
        });

        $this->getJson('/api/residences')->assertJsonPath('data.0.stock_total', 7);
        $residence->delete();
        $this->getJson('/api/residences')->assertJsonPath('meta.total', 0);
    }

    public function test_catalogue_reads_share_a_rate_limit_per_ip(): void
    {
        $residence = Residence::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);

        for ($index = 0; $index < 60; $index++) {
            $this->getJson('/api/residences')->assertOk();
        }

        $this->getJson('/api/residences/'.$residence->id)->assertStatus(429)->assertHeader('Retry-After');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
        $this->getJson('/api/residences/'.$residence->id)->assertOk();
    }
}
