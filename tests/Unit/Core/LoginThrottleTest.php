<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\Auth\LoginThrottle;
use Simflex\Core\System\Container;
use Tests\Support\MockDb;

/**
 * Защита входа от перебора (Auth\LoginThrottle): блокировка по логину и по IP, остаток попыток, одна строка журнала
 * на блокировку, очистка журнала. База — мок: проверяются запросы и их параметры
 */
class LoginThrottleTest extends Unit
{
    use MockDb;

    private const NOW = 1_800_000_000;

    public function testLimitsComeFromConfig(): void
    {
        Container::getConfig()->loginMaxFailures = 7;
        $throttle = new LoginThrottle(lockMinutes: 3);
        $this->assertSame(7, $throttle->maxFailures);
        $this->assertSame(3, $throttle->lockMinutes);
        $this->assertSame(20, $throttle->ipMaxFailures);
        $this->assertSame(2, $throttle->warnRemaining);
        $this->assertSame(60, $throttle->keepDays);
        $this->assertSame(50000, $throttle->maxRows);
        $this->assertSame('admin', LoginThrottle::normalize("  AdMin \n"));
    }

    public function testLoginIsLockedAfterMaxFailures(): void
    {
        $throttle = new LoginThrottle(maxFailures: 3, lockMinutes: 15);
        $lastFailure = self::NOW - 60;
        $this->mockRows(
            [['last_success' => null], ['failures' => 3, 'last_time' => $this->time($lastFailure)]],
            $queries
        );

        $status = $throttle->getStatus(' Admin ', self::NOW);

        $this->assertSame(['failures' => 3, 'remaining' => 0, 'lockedUntil' => $lastFailure + 15 * 60], $status);
        $this->assertContains('admin', $queries[0][1]);
        // время — параметром запроса, а не строкой в SQL
        $this->assertStringContainsString('time_create > :since', $queries[1][0]);
        $this->assertStringNotContainsString($this->time(self::NOW - 15 * 60), $queries[1][0]);
        $this->assertSame($this->time(self::NOW - 15 * 60), $queries[1][1]['since']);
    }

    public function testSuccessfulLoginResetsFailuresAndLockEnds(): void
    {
        $throttle = new LoginThrottle(maxFailures: 3, lockMinutes: 15);
        $success = $this->time(self::NOW - 120);
        $this->mockRows([['last_success' => $success], ['failures' => 0, 'last_time' => null]], $queries);
        $this->assertSame(
            ['failures' => 0, 'remaining' => 3, 'lockedUntil' => null],
            $throttle->getStatus('a', self::NOW)
        );
        // неудачи считаются только после последнего успешного входа
        $this->assertSame($success, $queries[1][1]['since']);

        // блокировка кончилась: последняя неудача — раньше, чем lockMinutes назад
        $this->mockRows([['last_success' => null], ['failures' => 3, 'last_time' => $this->time(self::NOW - 16 * 60)]]);
        $this->assertNull($throttle->getStatus('a', self::NOW)['lockedUntil']);
    }

    public function testWarnRemainingOnlyNearLock(): void
    {
        $throttle = new LoginThrottle(maxFailures: 5, warnRemaining: 2);
        $this->mockRows([['last_success' => null], ['failures' => 3, 'last_time' => $this->time(self::NOW)]]);
        $this->assertSame(2, $throttle->getWarnRemaining('a', self::NOW));
        $this->mockRows([['last_success' => null], ['failures' => 2, 'last_time' => $this->time(self::NOW)]]);
        $this->assertNull($throttle->getWarnRemaining('a', self::NOW));
    }

    public function testIpIsLockedAfterIpMaxFailures(): void
    {
        $throttle = new LoginThrottle(ipMaxFailures: 20, lockMinutes: 15);
        $this->mockDb()->expects($this->never())->method('query');
        // адрес не определён — по IP не блокируется
        $this->assertNull($throttle->getIpLockedUntil('', self::NOW));

        $this->mockRows([['failures' => 20, 'last_time' => $this->time(self::NOW - 30)]], $queries);
        $this->assertSame(self::NOW - 30 + 15 * 60, $throttle->getIpLockedUntil('203.0.113.7', self::NOW));
        $this->assertContains('203.0.113.7', $queries[0][1]);
        $this->mockRows([['failures' => 19, 'last_time' => $this->time(self::NOW - 30)]]);
        $this->assertNull($throttle->getIpLockedUntil('203.0.113.7', self::NOW));

        // по логину не закрыт, по IP закрыт — вход закрыт
        $this->mockRows([
            ['last_success' => null],
            ['failures' => 0, 'last_time' => null],
            ['failures' => 20, 'last_time' => $this->time(self::NOW)],
        ]);
        $this->assertSame(self::NOW + 15 * 60, $throttle->getLockedUntil('a', '203.0.113.7', self::NOW));
    }

    public function testAttemptsDuringLockShareOneRow(): void
    {
        $throttle = new LoginThrottle(lockMinutes: 15);
        $this->mockRows([['attempt_id' => 7, 'locked' => 1]], $queries);

        $throttle->record('Admin', '203.0.113.7', 'agent', false, isLocked: true, now: self::NOW);

        $this->assertCount(2, $queries);
        $this->assertStringContainsString(':since', $queries[0][0]);
        $this->assertStringStartsWith('update `login_attempt` set `repeats` = repeats + 1', $queries[1][0]);
        $this->assertSame([$this->time(self::NOW), 7], array_values($queries[1][1]));
    }

    public function testNewRowPrunesOldAndExtraRows(): void
    {
        $throttle = new LoginThrottle(keepDays: 60, maxRows: 50000);
        $db = $this->mockRows([], $queries);
        $db->method('insertId')->willReturn('50010');

        $throttle->record(
            'Admin',
            '203.0.113.7',
            'agent',
            false,
            15,
            isInactive: true,
            now: self::NOW
        );

        $insert = $queries[0];
        $this->assertMatchesRegularExpression('/^insert\s+into `login_attempt`/i', $insert[0]);
        $this->assertContains('admin', $insert[1]);
        $this->assertContains(15, $insert[1]);
        $deletes = array_values(array_filter($queries, fn(array $q) => str_starts_with($q[0], 'delete')));
        $this->assertCount(2, $deletes);
        $this->assertSame('delete from `login_attempt` WHERE time_create < :before', $deletes[0][0]);
        $this->assertSame(['before' => $this->time(self::NOW - 60 * 86400)], $deletes[0][1]);
        $this->assertSame('delete from `login_attempt` WHERE attempt_id <= :over_id', $deletes[1][0]);
        $this->assertSame(['over_id' => 10], $deletes[1][1]);
    }

    private function time(int $timestamp): string
    {
        return date('Y-m-d H:i:s', $timestamp);
    }
}
