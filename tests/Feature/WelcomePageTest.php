<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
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

    public function test_welcome_page_links_to_the_api_when_the_route_is_registered(): void
    {
        Route::get('/api/residences', [
            'as' => 'api.residences.index',
            'uses' => static fn () => response()->json([]),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="/api/residences"', escape: false)
            ->assertDontSee('id="api-status"', escape: false);
    }
}
