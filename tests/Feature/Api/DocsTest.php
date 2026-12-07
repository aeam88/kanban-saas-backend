<?php

namespace Tests\Feature\Api;

/**
 * Guards the documentation endpoints introduced with Scramble: they must stay
 * public (no token) and expose a usable OpenAPI document.
 */
class DocsTest extends ApiTestCase
{
    public function test_docs_ui_is_publicly_accessible(): void
    {
        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('Kanban SaaS API');
    }

    public function test_openapi_spec_is_publicly_accessible(): void
    {
        $response = $this->getJson('/docs/api.json')->assertOk();

        $this->assertStringStartsWith('3.1', $response->json('openapi'));
        $this->assertSame('Kanban SaaS API', $response->json('info.title'));
        $this->assertNotEmpty($response->json('paths'));
        $this->assertNotEmpty($response->json('components.securitySchemes'));
    }

    public function test_openapi_spec_points_at_the_production_server(): void
    {
        $response = $this->getJson('/docs/api.json')->assertOk();

        $this->assertSame(
            'https://kanban-saas-backend.onrender.com/api',
            $response->json('servers.0.url'),
        );
    }

    public function test_openapi_spec_documents_auth_and_uses_bearer_security(): void
    {
        $response = $this->getJson('/docs/api.json')->assertOk();

        $this->assertArrayHasKey('/login', $response->json('paths'));
        $this->assertArrayHasKey('/workspaces', $response->json('paths'));

        // Sanctum-protected operations must be documented as public-safe bearer auth.
        $this->assertArrayHasKey('http', $response->json('components.securitySchemes'));
        $this->assertSame([], $response->json('paths./login.post.security'));
    }
}
