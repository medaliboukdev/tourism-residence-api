<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    public function test_local_environment_serves_the_api_documentation_and_specification(): void
    {
        $this->app->instance('env', 'local');

        $this->get('/docs/api')->assertOk();

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonStructure(['openapi', 'info' => ['title', 'version']]);
    }

    public function test_production_environment_restricts_api_documentation(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/docs/api')->assertForbidden();
        $this->getJson('/docs/api.json')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('href="/docs/api"', escape: false);
    }
}
