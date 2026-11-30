<?php

namespace Jauntin\HorizonAccess\Tests\Unit\Http;

use Illuminate\Support\Facades\Config;
use Jauntin\HorizonAccess\Tests\TestCase;
use Laravel\Socialite\SocialiteManager;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\User;

class GithubAuthFlowTest extends TestCase
{
    public function testRedirectRouteSendsUserToGithub(): void
    {
        Config::set('horizon-access.github.client_id', 'client-id');
        Config::set('horizon-access.github.client_secret', 'client-secret');

        $response = $this->get('/horizon/auth/redirect');

        $response->assertRedirect();
        $url = parse_url($response->headers->get('Location'));
        parse_str($url['query'], $query);

        $this->assertSame('https://github.com/login/oauth/authorize', "{$url['scheme']}://{$url['host']}{$url['path']}");
        $this->assertSame('client-id', $query['client_id']);
        $this->assertSame('http://localhost/horizon/auth/callback', $query['redirect_uri']);
        $this->assertSame('user:email,read:org', $query['scope']);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame(40, strlen($query['state']));
        $this->assertSame($query['state'], session('state'));
    }

    public function testCallbackRouteStoresUserAndRedirectsHome(): void
    {
        $user = (new User())->setToken('token')->setRaw(['login' => 'alice']);
        $provider = $this->createStub(GithubProvider::class);
        $provider->method('user')->willReturn($user);
        $manager = $this->createStub(SocialiteManager::class);
        $manager->method('buildProvider')->willReturn($provider);
        $this->app->instance(SocialiteManager::class, $manager);

        $this->get('/horizon/auth/callback')
            ->assertRedirect('/horizon')
            ->assertSessionHas('jauntin-github-user', $user);
    }

    public function testCallbackRouteRejectsInvalidState(): void
    {
        $this->get('/horizon/auth/callback?state=wrong&code=code')
            ->assertStatus(500)
            ->assertSeeText('Unable to authenticate with Github. Please try again.');
    }
}
