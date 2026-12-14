<?php

namespace Tests\Feature;

use App\Http\Controllers\EmbedTokenProxyController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PmsEmbedPermissionTest extends TestCase
{
    private function tokenRequest(array $permissions, ?string $scope): Request
    {
        $user = new class extends User {
            public array $granted = [];

            public function getRoleAttribute(): string
            {
                return 'branch';
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }

            public function checkPermissionTo($permission, $guardName = null): bool
            {
                return in_array($permission, $this->granted, true);
            }
        };
        $user->granted = $permissions;

        $request = Request::create('/', 'POST', array_filter(['scope' => $scope]));
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_user_gets_a_token_only_for_a_permitted_page(): void
    {
        Http::fake(['*' => Http::response(['token' => 'abc'])]);
        config(['services.laganisutra_embed.token_url' => 'https://embed.test/token']);

        $response = app(EmbedTokenProxyController::class)->stocksOfTheDayToken(
            $this->tokenRequest(['view pms backtest trend'], 'backtest-trend'),
        );

        $this->assertSame('abc', $response->getData()->token);
    }

    public function test_other_pages_and_missing_scope_are_forbidden(): void
    {
        Http::fake();

        foreach (['admin-trading', 'unknown', null] as $scope) {
            try {
                app(EmbedTokenProxyController::class)->stocksOfTheDayToken(
                    $this->tokenRequest(['view pms backtest trend'], $scope),
                );
                $this->fail("Scope [$scope] should be forbidden.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        Http::assertNothingSent();
    }
}
