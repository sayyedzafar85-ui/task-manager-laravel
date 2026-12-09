<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiInfoTest extends TestCase
{
    public function test_api_root_describes_the_api(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.health', url('/up'));
    }

    public function test_site_root_redirects_to_api(): void
    {
        $this->get('/')->assertRedirect('/api');
    }

    public function test_unknown_api_route_is_json_404(): void
    {
        $this->getJson('/api/nope')->assertNotFound()->assertJsonPath('success', false);
    }
}
