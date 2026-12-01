<?php

namespace Jauntin\HorizonAccess\Tests\Unit;

use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Jauntin\HorizonAccess\Facades\HorizonAccess as HorizonAccessFacade;
use Jauntin\HorizonAccess\HorizonAccess;
use Jauntin\HorizonAccess\Http\Controllers\GithubController;
use Jauntin\HorizonAccess\Http\Middleware\RedirectToSocialIfNotAuthenticated;
use Jauntin\HorizonAccess\Tests\TestCase;

class HorizonAccessServiceProviderTest extends TestCase
{
    public function testDefaultConfig(): void
    {
        $this->assertSame([
            'github' => [
                'client_id' => null,
                'client_secret' => null,
                'redirect' => '/horizon/auth/callback',
            ],
            'enabled' => false,
            'middleware' => 'horizon-access',
            'home' => '/horizon',
            'redirect' => '/horizon/auth/redirect',
            'callback' => '/horizon/auth/callback',
            'session-key' => 'jauntin-github-user',
            'team-members-uri' => '/orgs/jauntin/teams/administrators/members',
        ], Config::get('horizon-access'));
    }

    public function testMiddlewareGroups(): void
    {
        $groups = $this->app->make(Router::class)->getMiddlewareGroups();

        $this->assertSame([StartSession::class], $groups['social-auth']);
        $this->assertSame([StartSession::class, RedirectToSocialIfNotAuthenticated::class], $groups['horizon-access']);
    }

    public function testRoutes(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'horizon/'))
            ->map(fn ($route) => [
                'methods' => $route->methods(),
                'uri' => $route->uri(),
                'action' => $route->getActionName(),
                'middleware' => $route->gatherMiddleware(),
            ])
            ->values()
            ->all();

        $this->assertSame([
            [
                'methods' => ['GET', 'HEAD'],
                'uri' => 'horizon/auth/redirect',
                'action' => GithubController::class . '@redirect',
                'middleware' => ['social-auth'],
            ],
            [
                'methods' => ['GET', 'HEAD'],
                'uri' => 'horizon/auth/callback',
                'action' => GithubController::class . '@callback',
                'middleware' => ['social-auth'],
            ],
        ], $routes);
    }

    public function testFacadeResolvesHorizonAccess(): void
    {
        $this->assertInstanceOf(HorizonAccess::class, HorizonAccessFacade::getFacadeRoot());
    }

    public function testEnabledReadsConfig(): void
    {
        Config::set('horizon-access.enabled', true);
        $this->assertTrue(HorizonAccessFacade::enabled());

        Config::set('horizon-access.enabled', false);
        $this->assertFalse(HorizonAccessFacade::enabled());
    }

    public function testDefineGateDefinesViewHorizon(): void
    {
        $this->assertFalse(Gate::has('viewHorizon'));

        HorizonAccessFacade::defineGate();

        $this->assertTrue(Gate::has('viewHorizon'));
    }
}
