<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\Auth\Auth\BasicAuthMiddleware;
use Simflex\Core\Auth\Auth\CookieMiddleware;
use Simflex\Core\Auth\Password;
use Simflex\Core\Http\Request;
use Simflex\Core\Models\User;
use Simflex\Core\System\Container;
use Tests\Support\MockDb;

class AuthMiddlewareTest extends Unit
{
    use MockDb;

    public function testBasicMiddlewareAuthenticatesOnlyWithValidPassword(): void
    {
        $originalRequest = Container::get('request');
        $user = ['user_id' => 41, 'login' => 'test-user', 'active' => 1, 'password' => Password::hash('Test password')];
        try {
            foreach (['Test password', 'Wrong password'] as $password) {
                Container::set('request', Request::create(server: ['PHP_AUTH_USER' => $user['login'], 'PHP_AUTH_PW' => $password]));
                $this->mockRows([$user], $queries);
                $result = (new BasicAuthMiddleware())->handle(null, static fn(?User $current) => $current?->getId());
                self::assertSame($password === 'Test password' ? 41 : null, $result);
                self::assertCount(1, $queries);
                self::assertContains($user['login'], $queries[0][1]);
            }
        } finally {
            Container::set('request', $originalRequest);
        }
    }

    public function testRememberCookieLooksUpOnlyValidUnexpiredTokens(): void
    {
        $originalCookies = $_COOKIE;
        $cookie = 'sample-remember-token';
        $_COOKIE['ssft'] = $cookie;
        try {
            $this->mockRows([], $queries);
            $middleware = new CookieMiddleware();
            self::assertNull($middleware->handle(null, static fn(?User $current) => $current));
            self::assertCount(2, $queries);
            self::assertStringContainsString('time_expires > NOW()', $queries[1][0]);
            self::assertSame([hash('sha256', $cookie)], array_values($queries[1][1]));

            $authenticated = (new User())->fill(['user_id' => 42]);
            self::assertSame($authenticated, $middleware->handle($authenticated, static fn(User $current) => $current));
            self::assertCount(2, $queries);
        } finally {
            $_COOKIE = $originalCookies;
        }
    }
}
