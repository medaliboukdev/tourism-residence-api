<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    public function test_local_environment_serves_the_api_documentation_and_specification(): void
    {
        $this->app->instance('env', 'local');

        $this->get('/docs/api')->assertOk();

        $response = $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonStructure(['openapi', 'info' => ['title', 'version']]);

        $parameters = array_column($response->json('paths./residences.get.parameters'), 'name');

        $this->assertEqualsCanonicalizing([
            'nom', 'destination', 'type_hebergement', 'sort', 'direction', 'page', 'per_page',
        ], $parameters);

        $properties = $response->json('components.schemas.ResidenceResource.properties');

        $this->assertEquals([
            'id' => 'integer',
            'nom' => 'string',
            'destination' => 'string',
            'indice_popularite' => 'integer',
            'prix' => 'string',
            'prix_promo' => ['string', 'null'],
            'stock_total' => 'integer',
        ], array_map(static fn (array $property) => $property['type'], $properties));
    }

    public function test_production_environment_restricts_api_documentation(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/docs/api')->assertForbidden();
        $this->getJson('/docs/api.json')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('href="/docs/api"', escape: false);
    }
}
