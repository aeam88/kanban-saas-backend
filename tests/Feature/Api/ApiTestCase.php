<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsKanbanData;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use BuildsKanbanData;
    use RefreshDatabase;

    /**
     * Create a real Sanctum access token for the given user (or a fresh one).
     */
    protected function tokenFor(?User $user = null): string
    {
        $user ??= $this->makeUser();

        return $user->createToken('api-token')->plainTextToken;
    }

    /**
     * Sanctum's RequestGuard caches the resolved user for the whole app instance.
     * Every real HTTP request boots a fresh app, but tests share a single one, so
     * the guards are flushed before each request to keep requests isolated.
     */
    public function call(
        $method,
        $uri,
        $parameters = [],
        $cookies = [],
        $files = [],
        $server = [],
        $content = null,
    ) {
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /**
     * Authenticate the next request(s) as the given user and return the token.
     */
    protected function actingAsUser(?User $user = null): string
    {
        $token = $this->tokenFor($user);
        $this->withToken($token);

        return $token;
    }
}
