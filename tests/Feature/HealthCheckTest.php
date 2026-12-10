<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_the_application_health_endpoint_responds_successfully(): void
    {
        $this->get('/up')->assertOk();
    }
}
