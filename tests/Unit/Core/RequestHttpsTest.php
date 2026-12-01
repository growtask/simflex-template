<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\Auth\CookieTokenBag;
use Simflex\Core\Http\Request;
use Simflex\Core\System\Container;
use Simflex\Core\System\Session;

/**
 * HTTPS запроса (Request::isHttps()): признак веб-сервера или X-Forwarded-Proto только от доверенного прокси
 * (ConfigBase::$trustedProxies); флаг Secure cookie «Запомнить меня» и cookie сессии за прокси
 */
class RequestHttpsTest extends Unit
{
    private const PROXY = '172.18.0.5';
    private const VISITOR = '203.0.113.7';

    private mixed $config = null;
    private mixed $request = null;

    protected function _before(): void
    {
        $this->config = Container::get('config');
        $this->request = Container::get('request');
        Container::set('config', clone $this->config);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
        Container::set('request', $this->request);
    }

    public function testServerHttpsFlag(): void
    {
        foreach (['on', 'ON', '1', 'yes'] as $https) {
            $this->assertTrue($this->isHttps(['HTTPS' => $https]), $https);
        }
        foreach (['', 'off', 'OFF', '0'] as $https) {
            $this->assertFalse($this->isHttps(['HTTPS' => $https]), $https);
        }
        $this->assertFalse($this->isHttps([]));
        // заголовок не отменяет признак веб-сервера
        $this->assertTrue($this->isHttps(['HTTPS' => 'on', 'REMOTE_ADDR' => self::PROXY], 'http'));
        // другие заголовки прокси не учитываются
        $this->assertFalse($this->isHttps(['REMOTE_ADDR' => self::PROXY, 'SERVER_PORT' => '443'] + [
            'HTTP_X_FORWARDED_SSL' => 'on',
            'HTTP_FRONT_END_HTTPS' => 'on',
            'HTTP_X_FORWARDED_PORT' => '443',
            'HTTP_X_FORWARDED_SCHEME' => 'https',
            'HTTP_FORWARDED' => 'proto=https',
        ]));
    }

    public function testForwardedProtoIsTrustedOnlyFromProxy(): void
    {
        $proxy = ['REMOTE_ADDR' => self::PROXY];
        foreach (['https', 'HTTPS', ' https ', 'http, https', 'https,https', 'evil , HtTpS'] as $proto) {
            $this->assertTrue($this->isHttps($proxy, $proto), $proto);
        }
        // последнее значение выставил ближайший прокси, начало списка мог прислать браузер
        foreach (['http', 'https, http', 'https,', 'https, ', '', ' ', ',', 'https2', 'https;', 'ws', 'on', '1'] as $proto) {
            $this->assertFalse($this->isHttps($proxy, $proto), var_export($proto, true));
        }
        $this->assertFalse($this->isHttps($proxy));
        foreach (['::1', '127.0.0.1', '10.1.2.3', '192.168.0.10', 'fd00::5'] as $remote) {
            $this->assertTrue($this->isHttps(['REMOTE_ADDR' => $remote], 'https'), $remote);
        }

        // не от прокси: заголовок мог прислать сам посетитель
        foreach ([self::VISITOR, '2001:db8::1', '', 'localhost', '172.18.0.5, 203.0.113.7'] as $remote) {
            $this->assertFalse($this->isHttps(['REMOTE_ADDR' => $remote], 'https'), $remote);
        }
        $this->assertFalse($this->isHttps([], 'https'));

        // пустой список доверенных — заголовок не читается никогда
        Container::getConfig()->trustedProxies = [];
        $this->assertFalse($this->isHttps($proxy, 'https'));
        $this->assertFalse($this->isHttps(['REMOTE_ADDR' => '127.0.0.1'], 'https'));
        $this->assertTrue($this->isHttps(['HTTPS' => 'on', 'REMOTE_ADDR' => self::VISITOR]));
        Container::getConfig()->trustedProxies = [self::VISITOR];
        $this->assertTrue($this->isHttps(['REMOTE_ADDR' => self::VISITOR], 'https'));
        $this->assertFalse($this->isHttps($proxy, 'https'));
    }

    public function testHttpsIsNotCachedBetweenConfigChanges(): void
    {
        $request = Request::create(server: ['REMOTE_ADDR' => self::PROXY, 'HTTP_X_FORWARDED_PROTO' => 'https']);
        $this->assertTrue($request->isHttps());
        $this->assertSame('https://localhost/', $request->getFullUrl());
        Container::getConfig()->trustedProxies = [];
        $this->assertFalse($request->isHttps());
        $this->assertSame('http://localhost/', $request->getFullUrl());
    }

    public function testCookieFlagsBehindProxy(): void
    {
        foreach ([[self::PROXY, true], [self::VISITOR, false]] as [$remote, $isSecure]) {
            Container::set('request', Request::create(server: [
                'REMOTE_ADDR' => $remote,
                'HTTP_X_FORWARDED_PROTO' => 'https',
            ]));
            $bag = new CookieTokenBag('a');
            $cookie = (new \ReflectionProperty(CookieTokenBag::class, 'cookies'))->getValue($bag)['token'];
            $options = $cookie->getOptions();
            $this->assertSame($isSecure, $options['secure'], $remote);
            $this->assertTrue($options['httponly']);
            $this->assertSame('Lax', $options['samesite']);

            $session = Session::getCookieParams();
            $this->assertSame($isSecure, $session['secure'], $remote);
            $this->assertTrue($session['httponly']);
            $this->assertSame('Lax', $session['samesite']);
            $this->assertSame(\url('/catalog'), ($isSecure ? 'https' : 'http') . '://localhost/catalog');
        }
    }

    private function isHttps(array $server, ?string $forwardedProto = null): bool
    {
        if ($forwardedProto !== null) {
            $server['HTTP_X_FORWARDED_PROTO'] = $forwardedProto;
        }
        return Request::create(server: $server)->isHttps();
    }
}
