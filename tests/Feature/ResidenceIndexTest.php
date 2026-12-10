<?php

namespace Tests\Feature;

use App\Models\Hebergement;
use App\Models\Residence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ResidenceIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $database = DB::connection();

        if ($database->getDriverName() !== 'mysql' || $database->getDatabaseName() !== 'tourism_residence_test') {
            throw new RuntimeException('Run database tests against the dedicated MySQL database tourism_residence_test.');
        }
    }

    public function test_it_lists_residences_with_public_fields_and_total_stock(): void
    {
        $emptyResidence = Residence::factory()->create([
            'indice_popularite' => 20,
            'prix_promo' => null,
        ]);

        $residence = Residence::factory()->create([
            'nom' => 'Les Terrasses du Lac',
            'destination' => 'Évian-les-Bains',
            'indice_popularite' => 85,
            'prix' => '129.90',
            'prix_promo' => '99.90',
        ]);

        Hebergement::factory()->for($residence)->create(['type' => 'cottage', 'stock' => 3]);
        Hebergement::factory()->for($residence)->create(['type' => 'special', 'stock' => 4]);

        $this->getJson('/api/residences')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', [
                'id' => $residence->id,
                'nom' => 'Les Terrasses du Lac',
                'destination' => 'Évian-les-Bains',
                'indice_popularite' => 85,
                'prix' => '129.90',
                'prix_promo' => '99.90',
                'stock_total' => 7,
            ])
            ->assertJsonPath('data.1.id', $emptyResidence->id)
            ->assertJsonPath('data.1.prix_promo', null)
            ->assertJsonPath('data.1.stock_total', 0);
    }

    public function test_it_returns_a_paginated_empty_collection(): void
    {
        $this->getJson('/api/residences')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('links.next', null)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_it_filters_by_a_case_and_accent_insensitive_name_fragment(): void
    {
        $residence = Residence::factory()->create(['nom' => 'Résidence des Aulnes']);
        Residence::factory()->create(['nom' => 'Les Terrasses du Lac']);

        $this->getJson('/api/residences?nom=RESIDENCE')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);
    }

    public function test_it_filters_by_a_case_and_accent_insensitive_destination_fragment(): void
    {
        $residence = Residence::factory()->create(['destination' => 'Évian-les-Bains']);
        Residence::factory()->create(['destination' => 'Annecy']);

        $this->getJson('/api/residences?destination=EVian')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);
    }

    public function test_it_filters_by_the_exact_type_code_and_keeps_total_stock(): void
    {
        $residence = Residence::factory()->create();
        Hebergement::factory()->for($residence)->create(['type' => 'eco-lodge', 'stock' => 0]);
        Hebergement::factory()->for($residence)->create(['type' => 'special', 'stock' => 6]);
        Hebergement::factory()->create(['type' => 'eco-lodge-premium']);

        $this->getJson('/api/residences?type_hebergement=eco-lodge')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id])
            ->assertJsonPath('data.0.stock_total', 6);
    }

    public function test_it_combines_all_search_filters_using_and(): void
    {
        $residence = Residence::factory()->create(['nom' => 'Les Terrasses du Lac', 'destination' => 'Annecy']);
        $autreType = Residence::factory()->create(['nom' => 'Les Terrasses du Canal', 'destination' => 'Annecy']);
        $autreDestination = Residence::factory()->create(['nom' => 'Les Terrasses du Jura', 'destination' => 'Évian']);
        $autreNom = Residence::factory()->create(['nom' => 'Les Refuges du Port', 'destination' => 'Annecy']);

        Hebergement::factory()->for($residence)->create(['type' => 'cottage']);
        Hebergement::factory()->for($autreType)->create(['type' => 'special']);
        Hebergement::factory()->for($autreDestination)->create(['type' => 'cottage']);
        Hebergement::factory()->for($autreNom)->create(['type' => 'cottage']);

        $this->getJson('/api/residences?nom=terrasses&destination=annecy&type_hebergement=cottage')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);
    }

    public function test_it_searches_sql_wildcards_and_the_escape_character_as_literal_text(): void
    {
        $residence = Residence::factory()->create([
            'nom' => 'Le 100%_calme! chalet',
            'destination' => 'Rive_1%',
        ]);
        Residence::factory()->create(['nom' => 'Le 100ABCXcalme! chalet', 'destination' => 'RiveA1Z']);

        $this->getJson('/api/residences?'.http_build_query(['nom' => '100%_calme!']))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);

        $this->getJson('/api/residences?'.http_build_query(['destination' => 'Rive_1%']))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);
    }

    public function test_it_returns_an_empty_list_when_a_filter_has_no_match(): void
    {
        Residence::factory()->create(['destination' => 'Annecy']);

        $this->getJson('/api/residences?destination=lisbonne')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_it_ignores_empty_filters(): void
    {
        $residence = Residence::factory()->create();

        $this->getJson('/api/residences?nom=%20&destination=&type_hebergement=')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$residence->id]);
    }

    public function test_it_returns_json_validation_errors_without_an_accept_header(): void
    {
        $query = http_build_query([
            'nom' => ['Terrasses'],
            'destination' => str_repeat('a', 256),
            'type_hebergement' => 'Cottage!',
        ]);

        $this->get('/api/residences?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'destination', 'type_hebergement']);
    }

    public function test_it_sorts_by_popularity_in_both_directions(): void
    {
        $first = Residence::factory()->create(['indice_popularite' => 80]);
        $leastPopular = Residence::factory()->create(['indice_popularite' => 20]);
        $last = Residence::factory()->create(['indice_popularite' => 80]);

        $this->getJson('/api/residences?sort=popularite&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$leastPopular->id, $first->id, $last->id]);

        $this->getJson('/api/residences?sort=popularite&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$first->id, $last->id, $leastPopular->id]);
    }

    public function test_it_sorts_by_standard_price_in_both_directions(): void
    {
        $promoted = Residence::factory()->create(['prix' => '140.00', 'prix_promo' => '70.00']);
        $lowerPrice = Residence::factory()->create(['prix' => '100.00']);
        $samePrice = Residence::factory()->create(['prix' => '140.00', 'prix_promo' => '90.00']);

        $this->getJson('/api/residences?sort=prix&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$lowerPrice->id, $promoted->id, $samePrice->id]);

        $this->getJson('/api/residences?sort=prix')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$promoted->id, $samePrice->id, $lowerPrice->id]);
    }

    public function test_it_sorts_by_all_accommodations_stock_even_when_filtering_by_type(): void
    {
        $higherStock = Residence::factory()->create();
        $lowerStock = Residence::factory()->create();

        Hebergement::factory()->for($higherStock)->create(['type' => 'cottage', 'stock' => 0]);
        Hebergement::factory()->for($higherStock)->create(['type' => 'special', 'stock' => 9]);
        Hebergement::factory()->for($lowerStock)->create(['type' => 'cottage', 'stock' => 3]);
        Hebergement::factory()->for($lowerStock)->create(['type' => 'special', 'stock' => 1]);
        Hebergement::factory()->create(['type' => 'special', 'stock' => 100]);

        $this->getJson('/api/residences?type_hebergement=cottage&sort=stock&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$lowerStock->id, $higherStock->id])
            ->assertJsonPath('data.*.stock_total', [4, 9]);

        $this->getJson('/api/residences?type_hebergement=cottage&sort=stock&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$higherStock->id, $lowerStock->id]);

        $this->getJson('/api/residences?type_hebergement=cottage&sort=stock&direction=desc&per_page=1')
            ->assertOk()
            ->assertJsonPath('links.next', url('/api/residences?type_hebergement=cottage&sort=stock&direction=desc&per_page=1&page=2'));
    }

    public function test_it_treats_missing_accommodations_as_zero_when_sorting_by_stock(): void
    {
        $outOfStock = Residence::factory()->create();
        $noAccommodation = Residence::factory()->create();
        $available = Residence::factory()->create();

        Hebergement::factory()->for($outOfStock)->create(['stock' => 0]);
        Hebergement::factory()->for($available)->create(['stock' => 3]);

        $this->getJson('/api/residences?sort=stock&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$outOfStock->id, $noAccommodation->id, $available->id])
            ->assertJsonPath('data.*.stock_total', [0, 0, 3]);

        $this->getJson('/api/residences?sort=stock&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$available->id, $outOfStock->id, $noAccommodation->id]);
    }

    public function test_it_validates_sorting_and_pagination_parameters(): void
    {
        $this->getJson('/api/residences?sort=destination&direction=down&page=0&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'direction', 'page', 'per_page']);

        $this->getJson('/api/residences?page=2147483648&per_page=1.5')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page', 'per_page']);

        $this->getJson('/api/residences?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_it_preserves_filters_sorting_and_page_size_in_pagination_links(): void
    {
        $last = Residence::factory()->create(['nom' => 'Les Terrasses du Port', 'destination' => 'Annecy', 'prix' => '150.00']);
        $first = Residence::factory()->create(['nom' => 'Les Terrasses du Lac', 'destination' => 'Annecy', 'prix' => '90.00']);
        $second = Residence::factory()->create(['nom' => 'Les Terrasses du Canal', 'destination' => 'Annecy', 'prix' => '120.00']);
        Residence::factory()->create(['nom' => 'Les Terrasses du Tage', 'destination' => 'Lisbonne', 'prix' => '60.00']);

        $path = '/api/residences?nom=terrasses&destination=annecy&sort=prix&direction=asc&per_page=2';

        $this->getJson($path)
            ->assertOk()
            ->assertJsonPath('data.*.id', [$first->id, $second->id])
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('links.next', url($path.'&page=2'));

        $this->getJson($path.'&page=2')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$last->id])
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('links.prev', url($path.'&page=1'));

        $this->getJson($path.'&page=3')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_it_paginates_residences_in_a_stable_order_when_popularity_is_equal(): void
    {
        $residences = Residence::factory()->count(16)->create(['indice_popularite' => 85, 'destination' => 'Annecy']);
        Residence::factory()->create(['indice_popularite' => 90, 'destination' => 'Lisbonne']);

        $this->getJson('/api/residences?destination=annecy&ignored=1')
            ->assertOk()
            ->assertJsonPath('data.*.id', $residences->take(15)->modelKeys())
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('links.next', url('/api/residences?destination=annecy&page=2'));

        $this->getJson('/api/residences?destination=annecy&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $residences->last()->id)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('links.next', null);
    }
}
