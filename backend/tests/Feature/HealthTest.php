<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_backend_returns_health_status(): void
    {
        config([
            'session.driver' => 'database',
            'cache.default' => 'database',
            'database.connections.pgsql.host' => 'invalid.local',
        ]);

        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok');
    }

    public function test_unknown_api_route_returns_json_without_an_accept_header(): void
    {
        $this->get('/api/tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
