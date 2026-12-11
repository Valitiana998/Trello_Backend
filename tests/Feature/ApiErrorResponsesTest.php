<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use Tests\TestCase;

class ApiErrorResponsesTest extends TestCase
{
    public function test_mongodb_sanctum_tokens_use_string_keys(): void
    {
        $this->assertSame('string', (new PersonalAccessToken())->getKeyType());
    }

    public function test_protected_api_routes_return_a_clear_json_authentication_error(): void
    {
        $this->getJson('/api/projects')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Authentification requise. Connectez-vous puis réessayez.');
    }

    public function test_unknown_api_routes_return_a_json_not_found_error(): void
    {
        $this->getJson('/api/projects//tickets')
            ->assertNotFound()
            ->assertJsonPath('message', 'Route API introuvable. Vérifiez le chemin et les identifiants fournis.');
    }
}