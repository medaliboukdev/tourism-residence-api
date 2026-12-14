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

    public function test_request_parameters_and_fields_have_descriptions_and_examples(): void
    {
        $this->app->instance('env', 'local');
        $spec = $this->getJson('/docs/api.json')->assertOk()->json();

        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                foreach ($operation['parameters'] ?? [] as $parameter) {
                    $context = "{$method} {$path} ({$parameter['name']})";
                    $this->assertNotEmpty($parameter['description'] ?? null, $context);
                    $this->assertArrayHasKey('example', $parameter, $context);
                }
            }
        }

        foreach (['CreerResidenceRequest', 'ModifierResidenceRequest', 'CreerHebergementRequest', 'ModifierHebergementRequest'] as $schema) {
            foreach ($spec['components']['schemas'][$schema]['properties'] as $name => $field) {
                $this->assertNotEmpty($field['description'] ?? null, "{$schema}.{$name}");
                $this->assertNotEmpty($field['examples'] ?? [], "{$schema}.{$name}");
            }
        }
    }

    public function test_response_fields_have_descriptions_and_typed_examples(): void
    {
        $this->app->instance('env', 'local');
        $schemas = $this->getJson('/docs/api.json')->assertOk()->json('components.schemas');

        foreach (['ResidenceResource', 'ResidenceDetailResource', 'HebergementResource', 'PhotoHebergementResource'] as $schema) {
            foreach ($schemas[$schema]['properties'] as $name => $field) {
                $context = "{$schema}.{$name}";
                $this->assertNotEmpty($field['description'] ?? null, $context);
                $this->assertNotEmpty($field['examples'] ?? [], $context);
                foreach ($field['examples'] as $example) {
                    $this->assertContains(strtolower(gettype($example)), (array) $field['type'], $context);
                }
            }
        }

        $detail = $schemas['ResidenceDetailResource']['properties'];
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $detail['prix']['examples'][0]);
        $this->assertContains(null, $detail['prix_promo']['examples']);
        $photo = $detail['hebergements']['examples'][0][0]['photos'][0];
        $this->assertIsInt($photo['id']);
        $this->assertIsString($photo['url']);
    }

    public function test_catalogue_errors_document_the_relevant_resource_field_and_retry_delay(): void
    {
        $this->app->instance('env', 'local');
        $paths = $this->getJson('/docs/api.json')->assertOk()->json('paths');
        $residence = '/residences/{residence}';
        $hebergement = $residence.'/hebergements/{hebergement}';

        foreach ([
            [$residence, 'get', 'Résidence'],
            [$residence, 'patch', 'Résidence'],
            [$residence, 'delete', 'Résidence'],
            [$residence.'/hebergements', 'post', 'Résidence'],
            [$hebergement, 'patch', 'Hébergement'],
            [$hebergement, 'delete', 'Hébergement'],
            [$hebergement.'/photos/{photo}', 'delete', 'Photo'],
        ] as [$path, $method, $resource]) {
            $response = $paths[$path][$method]['responses'][404];
            $this->assertStringContainsString('introuvable', $response['description']);
            $this->assertStringStartsWith($resource, $response['content']['application/json']['example']['message']);
        }

        foreach ([
            ['/residences', 'get', 'per_page'],
            ['/residences', 'post', 'prix'],
            [$residence, 'patch', 'prix'],
            [$residence.'/hebergements', 'post', 'capacite_maximale'],
            [$hebergement, 'patch', 'capacite_maximale'],
        ] as [$path, $method, $field]) {
            $response = $paths[$path][$method]['responses'][422];
            $this->assertStringContainsString('invalides', $response['description']);
            $example = $response['content']['application/json']['example'];
            $this->assertSame([$example['message']], $example['errors'][$field]);
        }

        foreach (['/residences', $residence] as $path) {
            $response = $paths[$path]['get']['responses'][429];
            $this->assertStringContainsString('60 requêtes', $response['description']);
            $this->assertGreaterThan(0, $response['headers']['Retry-After']['example']);
            $this->assertSame('Trop de requêtes.', $response['content']['application/json']['example']['message']);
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
