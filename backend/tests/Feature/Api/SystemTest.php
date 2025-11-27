<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class SystemTest extends TestCase
{
    public function test_ping_returns_successful_response(): void
    {
        $response = $this->getJson('/api/ping');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'pong',
                'status' => 'ok',
            ]);
    }
}
