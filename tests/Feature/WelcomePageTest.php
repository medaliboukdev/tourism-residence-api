<?php

namespace Tests\Feature;

use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    public function test_welcome_page_identifies_the_api_and_its_catalog_endpoint(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Tourism Residence API')
            ->assertSee('/api/residences');
    }

    public function test_welcome_page_links_to_the_api_documentation_in_the_local_environment(): void
    {
        $this->app->instance('env', 'local');

        $this->get('/')
            ->assertOk()
            ->assertSee('href="/docs/api"', escape: false);
    }
}
