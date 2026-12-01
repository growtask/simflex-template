<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\Helpers\Ip;
use Simflex\Core\Http\Request;
use Simflex\Core\System\Container;

/**
 * IP посетителя (Request::getIp()): X-Forwarded-For принимается только от доверенного прокси
 * (ConfigBase::$trustedProxies); подсети IPv4 и IPv6 (Helpers\Ip)
 */
class RequestIpTest extends Unit
{
    private mixed $config = null;

    protected function _before(): void
    {
        $this->config = Container::get('config');
        Container::set('config', clone $this->config);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
    }

    public function testForwardedForIsTrustedOnlyFromProxy(): void
    {
        // прокси хостинга или Docker (частная сеть): последний адрес списка — его дописал прокси
        $this->assertSame('203.0.113.7', $this->getIp('172.18.0.5', '6.6.6.6, 203.0.113.7'));
        $this->assertSame('2001:db8::1', $this->getIp('::1', '2001:db8::1'));
        $this->assertSame('203.0.113.7', $this->getIp('127.0.0.1', ' 203.0.113.7 '));
        // запрос не от прокси: заголовок мог прислать сам посетитель
        $this->assertSame('198.51.100.1', $this->getIp('198.51.100.1', '10.0.0.1'));
        // нет заголовка или последний адрес неверный — адрес соединения
        $this->assertSame('172.18.0.5', $this->getIp('172.18.0.5', null));
        $this->assertSame('172.18.0.5', $this->getIp('172.18.0.5', '203.0.113.7, unknown'));
        $this->assertSame('', $this->getIp(null, '203.0.113.7'));

        Container::getConfig()->trustedProxies = [];
        $this->assertSame('172.18.0.5', $this->getIp('172.18.0.5', '203.0.113.7'));
        Container::getConfig()->trustedProxies = ['198.51.100.0/24'];
        $this->assertSame('203.0.113.7', $this->getIp('198.51.100.1', '203.0.113.7'));
    }

    public function testIpRanges(): void
    {
        $private = Container::getConfig()->trustedProxies;
        foreach (['127.0.0.1', '10.255.0.1', '172.16.0.1', '172.31.255.255', '192.168.1.1', '::1', 'fd12::1'] as $ip) {
            $this->assertTrue(Ip::isInRanges($ip, $private), $ip);
        }
        foreach (['172.32.0.1', '192.169.0.1', '8.8.8.8', 'fe80::1', '2001:db8::1', 'localhost', ''] as $ip) {
            $this->assertFalse(Ip::isInRanges($ip, $private), $ip);
        }
        $this->assertTrue(Ip::isInRanges('203.0.113.7', ['203.0.113.7']));
        $this->assertTrue(Ip::isInRanges('203.0.113.7', ['0.0.0.0/0']));
        $this->assertTrue(Ip::isInRanges('203.0.113.7', ['203.0.113.0/25']));
        $this->assertFalse(Ip::isInRanges('203.0.113.200', ['203.0.113.0/25']));
        // IPv4 не входит в подсеть IPv6 и наоборот, неверные диапазоны пропускаются
        $this->assertFalse(Ip::isInRanges('10.0.0.1', ['::/0', 'bad', '10.0.0.0/33', '10.0.0.0/x']));
        $this->assertTrue(Ip::isInRanges('10.0.0.1', ['bad', '10.0.0.0/8']));
    }

    private function getIp(?string $remote, ?string $forwarded): string
    {
        $server = array_filter(['REMOTE_ADDR' => $remote, 'HTTP_X_FORWARDED_FOR' => $forwarded], 'is_string');
        return Request::create(server: $server)->getIp();
    }
}
