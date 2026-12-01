<?php

namespace Jauntin\HorizonAccess\Tests\Unit\Http\Middleware;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Jauntin\HorizonAccess\Tests\TestCase;
use Laravel\Socialite\Two\User;

class RedirectToSocialIfNotAuthenticatedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/horizon', fn () => 'dashboard')->middleware('horizon-access');
    }

    public function testRedirectsGuestWhenEnabled(): void
    {
        Config::set('horizon-access.enabled', true);

        $this->get('/horizon')->assertRedirect('/horizon/auth/redirect');
    }

    public function testPassesSignedInUserWhenEnabled(): void
    {
        Config::set('horizon-access.enabled', true);

        $this->withSession(['jauntin-github-user' => new User()])
            ->get('/horizon')
            ->assertOk()
            ->assertSee('dashboard');
    }

    public function testPassesGuestWhenDisabled(): void
    {
        Config::set('horizon-access.enabled', false);

        $this->get('/horizon')->assertOk()->assertSee('dashboard');
    }
}
