<?php

namespace Jauntin\HorizonAccess\Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Jauntin\HorizonAccess\Facades\HorizonAccess;
use Jauntin\HorizonAccess\Tests\TestCase;
use Laravel\Socialite\Two\User;

class GateProviderTest extends TestCase
{
    private const TEAM_URL = 'https://api.github.com/orgs/jauntin/teams/administrators/members';

    protected function setUp(): void
    {
        parent::setUp();
        HorizonAccess::defineGate();
    }

    private function signIn(string $login, string $token = 'token-1'): void
    {
        $user = (new User())->setToken($token)->setRaw(['login' => $login]);
        Session::put('jauntin-github-user', $user);
    }

    private function fakeTeam(array $logins): void
    {
        Http::fake([
            self::TEAM_URL => Http::response(array_map(fn ($login) => ['login' => $login], $logins)),
        ]);
    }

    public function testAllowsTeamMember(): void
    {
        $this->fakeTeam(['alice', 'bob']);
        $this->signIn('bob');

        $this->assertTrue(Gate::allows('viewHorizon'));
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === self::TEAM_URL
            && $request->hasHeader('accept', 'application/vnd.github.v3+json')
            && $request->hasHeader('Authorization', 'token token-1'));
    }

    public function testAllowsFirstTeamMember(): void
    {
        $this->fakeTeam(['alice', 'bob']);
        $this->signIn('alice');

        $this->assertTrue(Gate::allows('viewHorizon'));
    }

    public function testDeniesNonMember(): void
    {
        $this->fakeTeam(['alice', 'bob']);
        $this->signIn('mallory');

        $this->assertFalse(Gate::allows('viewHorizon'));
    }

    public function testDeniesWithoutSessionUser(): void
    {
        $this->fakeTeam(['alice']);

        $this->assertFalse(Gate::allows('viewHorizon'));
        Http::assertNothingSent();
    }

    public function testDeniesWhenGithubReturnsError(): void
    {
        Http::fake([self::TEAM_URL => Http::response(['message' => 'Bad credentials'], 401)]);
        $this->signIn('alice');

        $this->assertFalse(Gate::allows('viewHorizon'));
    }

    public function testCachesTeamMembersPerToken(): void
    {
        $this->fakeTeam(['alice']);
        $this->signIn('alice', 'token-1');

        $this->assertTrue(Gate::allows('viewHorizon'));
        $this->assertTrue(Gate::allows('viewHorizon'));
        Http::assertSentCount(1);

        $this->signIn('alice', 'token-2');
        $this->assertTrue(Gate::allows('viewHorizon'));
        Http::assertSentCount(2);
    }
}
