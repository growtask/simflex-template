<?php

namespace Tests\Unit\Admin;

use Codeception\Test\Unit;
use Simflex\Core\Admin\StandardPasswordNoticeSource;
use Simflex\Core\Auth\CookieTokenBag;
use Simflex\Core\Auth\Login;
use Simflex\Core\Auth\Password;
use Simflex\Core\Http\Cookie\CookieItem;
use Simflex\Core\Http\Request;
use Simflex\Core\DB\Schema;
use Simflex\Core\Models\User;
use Simflex\Core\System\Container;
use Simflex\Core\System\Privilege;
use Simflex\Core\System\Session;
use Tests\Support\MockDb;

class AuthTest extends Unit
{
    use MockDb;

    public function testAuthRedirectRequiresRootRelativePath(): void
    {
        foreach ([
            '/', '/admin/account', '/admin?next=https://example.invalid', '/search?q=a%20b', '/authors',
            '/' . str_repeat('a', Login::REDIRECT_MAX_LENGTH - 1),
        ] as $path) {
            $this->assertSame($path, Login::getSafeRedirect($path, ['/auth']));
        }
        foreach ([
            null, 42, ['/'], '', 'admin', 'https://example.invalid', '//example.invalid', '/\example.invalid',
            "/\t/example.invalid", '/a b',
            // закодированный адрес другого сайта, перевод строки и обратная косая черта
            '/%2F%2Fexample.invalid', '/%2f/example.invalid', '%2F%2Fexample.invalid', '/%5Cexample.invalid',
            '/a%0D%0ASet-Cookie:%20x=1', '/a%00',
            '/' . str_repeat('a', Login::REDIRECT_MAX_LENGTH),
            // запрещённые сайтом пути: сам путь и вложенные, в том числе закодированные
            '/auth', '/auth/', '/auth/login?r=%2F', '/auth#top', '/%61uth/login',
        ] as $path) {
            $this->assertSame('/', Login::getSafeRedirect($path, ['/auth/']), var_export($path, true));
        }
        $this->assertSame('/home', Login::getSafeRedirect('//example.invalid', default: '/home'));
    }

    public function testRememberCookieFlags(): void
    {
        $request = Container::get('request');
        try {
            foreach ([true, false] as $isHttps) {
                Container::set('request', Request::create(server: $isHttps ? ['HTTPS' => 'on'] : []));
                $bag = new CookieTokenBag('a');
                $cookie = (new \ReflectionProperty(CookieTokenBag::class, 'cookies'))->getValue($bag)['token'];
                $options = $cookie->getOptions();
                $this->assertSame($isHttps, $options['secure']);
                $this->assertTrue($options['httponly']);
                $this->assertSame('Lax', $options['samesite']);
            }
            // остальные cookie — без флагов, как раньше
            $this->assertSame(
                ['expires' => 0, 'path' => '/', 'secure' => false, 'httponly' => false],
                (new CookieItem('other'))->getOptions()
            );
            $this->expectException(\InvalidArgumentException::class);
            (new CookieItem('other'))->setFlags(false, false, 'lax');
        } finally {
            Container::set('request', $request);
        }
    }

    public function testStandardPasswordNoticeClearsWhenPasswordsChange(): void
    {
        set_error_handler(static fn(int $level, string $message) => str_starts_with($message, 'session_'));
        $previous = Session::get(StandardPasswordNoticeSource::SESSION_KEY);
        $user = Container::get('user');
        try {
            Container::set('user', new class () extends User {
                public function getPrivileges(): array
                {
                    return [Privilege::ADMIN => Privilege::ADMIN];
                }
            });
            $source = new StandardPasswordNoticeSource();
            $otherHash = Password::hash('safe-fixture-password');
            Privilege::reset();
            $this->mockRows([]);
            $this->assertTrue(Privilege::isActive(Privilege::ADMIN));
            $this->mockRows([['password' => $otherHash]], $customerQueries);
            $this->assertSame([], $source->getNotices());
            [$query, $values] = $customerQueries[0];
            $this->assertStringContainsString("password <> ''", $query);
            $this->assertStringContainsString('`user`.`active` =', $query);
            $this->assertStringContainsString('user.role_id IN (SELECT role_id FROM user_role WHERE active = 1)', $query);
            $this->assertStringContainsString('FROM user_privilege_personal', $query);
            $this->assertStringContainsString('FROM user_role_privilege', $query);
            $this->assertSame(['admin', 'dev', 'admin', 'dev', 1], array_values($values));

            $this->mockRows([['password' => $otherHash], ['password' => Password::hash('12345')]]);
            $this->assertSame('standard_passwords', $source->getNotices()[0]->key);

            $this->mockRows([['password' => $otherHash]]);
            $this->assertSame([], $source->getNotices());

            Container::getConfig()->devMode = true;
            $this->mockDb()->expects($this->never())->method('query');
            $this->assertSame([], $source->getNotices());
        } finally {
            Container::set('user', $user);
            Privilege::reset();
            Session::set(StandardPasswordNoticeSource::SESSION_KEY, $previous);
            restore_error_handler();
        }
    }

    public function testRememberTokenMigrationRevokesExistingEntries(): void
    {
        $migration = require codecept_root_dir('database/migrations/60_revoke_remember_tokens.php');
        $this->mockDb()->expects($this->once())->method('query')
            ->with($this->matchesRegularExpression('/^delete from `user_auth` where 1 = 1$/i'), [])
            ->willReturn(true);

        $migration->up((new \ReflectionClass(Schema::class))->newInstanceWithoutConstructor());
    }

    public function testRoleNotNullMigrationAssignsUserRoleBeforeAlteringColumn(): void
    {
        $migration = require codecept_root_dir('database/migrations/62_user_role_not_null.php');
        // пользователь без роли, затем роль «user»
        $this->mockRows([['user_id' => 7, 'role_id' => null], ['role_id' => 5, 'alias' => 'user']], $queries);
        $schema = $this->createMock(Schema::class);
        $schema->expects($this->once())->method('table')->with('user', $this->isCallable());

        $migration->up($schema);

        $updates = array_values(array_filter($queries, fn(array $q) => stripos($q[0], 'update') === 0));
        $this->assertCount(1, $updates);
        $this->assertMatchesRegularExpression('/role_id.* IS NULL/i', $updates[0][0]);
        $this->assertContains(5, $updates[0][1]);
    }

    public function testRoleNotNullMigrationStopsWithoutUserRole(): void
    {
        $migration = require codecept_root_dir('database/migrations/62_user_role_not_null.php');
        $this->mockRows([['user_id' => 7, 'role_id' => null]], $queries);
        $schema = $this->createMock(Schema::class);
        $schema->expects($this->never())->method('table');

        $this->expectException(\RuntimeException::class);
        $migration->up($schema);
    }
}
