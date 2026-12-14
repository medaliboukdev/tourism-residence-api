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

        $detail = $response->json('paths./residences/{residence}.get.responses');
        $this->assertArrayHasKey(200, $detail);
        $this->assertArrayHasKey(404, $detail);

        $detailProperties = $response->json('components.schemas.ResidenceDetailResource.properties');
        $this->assertEqualsCanonicalizing([
            ...array_keys($properties), 'description', 'hebergements',
        ], array_keys($detailProperties));

        $hebergementProperties = $response->json('components.schemas.HebergementResource.properties');
        $this->assertArrayNotHasKey('urls_photos', $hebergementProperties);
        $this->assertSame('array', $hebergementProperties['photos']['type']);
        $photoSchema = basename($hebergementProperties['photos']['items']['$ref']);
        $photoProperties = $response->json("components.schemas.$photoSchema.properties");
        $this->assertSame('integer', $photoProperties['id']['type']);
        $this->assertSame('string', $photoProperties['url']['type']);

        $residence = '/residences/{residence}';
        $hebergement = $residence.'/hebergements/{hebergement}';
        foreach ([$residence, $hebergement, $hebergement.'/photos/{photo}'] as $path) {
            $this->assertArrayHasKey(204, $response->json("paths.$path.delete.responses"));
        }
    }

    public function test_production_environment_restricts_api_documentation(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/docs/api')->assertForbidden();
        $this->getJson('/docs/api.json')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('href="/docs/api"', escape: false);
    }

    public function test_documentation_distinguishes_creation_and_partial_update(): void
    {
        $this->app->instance('env', 'local');

        $response = $this->getJson('/docs/api.json')->assertOk();
        $paths = $response->json('paths');
        $schemas = $response->json('components.schemas');

        foreach ([
            ['/residences', '/residences/{residence}', ['nom', 'destination', 'description', 'indice_popularite', 'prix']],
            ['/residences/{residence}/hebergements', '/residences/{residence}/hebergements/{hebergement}', ['nom', 'type', 'stock', 'capacite_maximale']],
        ] as [$collection, $element, $required]) {
            $creation = $paths[$collection]['post'];
            $modification = $paths[$element]['patch'];

            $this->assertArrayHasKey(201, $creation['responses']);
            $this->assertArrayHasKey(200, $modification['responses']);
            $this->assertArrayHasKey(404, $modification['responses']);

            $schemaCreation = $creation['requestBody']['content']['application/json']['schema']['$ref'];
            $schemaModification = $modification['requestBody']['content']['application/json']['schema']['$ref'];

            $this->assertEqualsCanonicalizing($required, $schemas[basename($schemaCreation)]['required']);
            $this->assertSame([], $schemas[basename($schemaModification)]['required'] ?? []);

            if (in_array('stock', $required, true)) {
                foreach ([$schemaCreation, $schemaModification] as $schema) {
                    $properties = $schemas[basename($schema)]['properties'];
                    $this->assertArrayNotHasKey('photos', $properties);
                    $this->assertSame('array', $properties['urls_photos']['type']);
                    $this->assertSame('string', $properties['urls_photos']['items']['type']);
                }
            }
        }
    }
}
