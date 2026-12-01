<?php

namespace Tests\Acceptance\Admin;

use Tests\Support\AcceptanceTester;

/**
 * Вход в админку
 */
class LoginCest
{
    private const LOGIN = 'codecept_noadmin';
    private const ROLE_ALIAS = 'codecept_noadmin';
    private const PASSWORD_LOGIN = 'codecept-password-login';
    private const UNDERSCORE_LOGIN = 'codecept_underscore';
    private const PASSWORD = 'example-test-password';
    private const WRONG_LOGIN_MESSAGE = 'Неверный логин или пароль';
    /** Ожидание ответа сайта в запросах curl, секунд: страница админки в Docker на Windows отвечает до 15 с */
    private const REQUEST_TIMEOUT = 60;

    public function _before(AcceptanceTester $I): void
    {
        $this->cleanup($I);
    }

    public function _after(AcceptanceTester $I): void
    {
        $this->cleanup($I);
    }

    public function tryToSeeLoginForm(AcceptanceTester $I): void
    {
        $I->amOnPage('/admin');
        $I->dontSeeErrors();
        $I->seeInTitle('Simflex Admin');
        $I->seeElement('input[name="login[login]"]');
        $I->seeElement('input[name="login[password]"]');
        $I->dontSeeElement('.menu');
    }

    public function tryToLoginWithWrongPassword(AcceptanceTester $I): void
    {
        $I->amOnPage('/admin');
        $I->fillField('login[login]', 'admin');
        $I->fillField('login[password]', 'wrong-password');
        $I->click('Войти');
        $I->wait(1);

        $I->seeElement('input[name="login[login]"]');
        $I->dontSeeElement('.menu');
        $I->see('Неверный логин или пароль', '.notice');
        // пароль не попадает в адрес страницы: форма отправляется POST
        $I->dontSeeInCurrentUrl('wrong-password');
    }

    public function tryToLoginAndSeeDashboard(AcceptanceTester $I): void
    {
        $I->loginAsAdmin();
        $I->amOnPage('/admin');
        $I->dontSeeErrors();
        $I->seeInTitle('Simflex Admin');
        $I->dontSeeElement('input[name="login[password]"]');
        $I->seeElement('.menu__groups');
        $I->seeElement('.page-head');
        $I->seeElementInDOM('.menu-account__name');
        // выход — на странице профиля, в меню ссылка на профиль
        $I->seeElementInDOM('a.menu-account[href="/admin/account"]');

        // ассеты должны отдаваться по настоящему URL, а не по утёкшему пути файловой системы
        $I->dontSeeInPageSource('/var/www/');

        $I->dontSeeLogProblems();
    }

    public function tryToReturnToRequestedPageAfterLogin(AcceptanceTester $I): void
    {
        $I->amOnPage('/admin/account');
        $I->fillField('login[login]', 'admin');
        $I->fillField('login[password]', '12345');
        $I->click('Войти');
        $I->waitForElement('.menu', 10);
        $I->seeCurrentUrlEquals('/admin/account');
        $I->dontSeeLogProblems();
    }

    public function tryToReturnToRequestedPageAfterLogout(AcceptanceTester $I): void
    {
        $I->loginAsAdmin();
        $I->amOnPage('/admin/logout?r=%2F');
        $I->seeCurrentUrlEquals('/');
        $I->amOnPage('/admin');
        $I->seeElement('input[name="login[login]"]');
        $I->dontSeeLogProblems();
    }

    public function tryToUpgradeLegacyPassword(AcceptanceTester $I): void
    {
        $this->createPasswordUser($I, md5(self::PASSWORD));
        $this->loginAsPasswordUser($I);

        $row = $I->grabRowsFromSql('SELECT password FROM user WHERE login = ?', [self::PASSWORD_LOGIN])[0];
        $I->assertTrue(password_verify(self::PASSWORD, $row['password']));
    }

    public function tryToLoginWithUnderscore(AcceptanceTester $I): void
    {
        $this->createPasswordUser($I, password_hash(self::PASSWORD, PASSWORD_DEFAULT), self::UNDERSCORE_LOGIN);
        $this->loginAsPasswordUser($I, self::UNDERSCORE_LOGIN, (string)(getenv('ADMIN_PATH') ?: '/admin'));
        $I->seeElementInDOM('.menu-account__name');
    }

    public function tryToUpgradeSha512CryptPassword(AcceptanceTester $I): void
    {
        $oldHash = crypt(self::PASSWORD, '$6$codecept$');
        $I->assertStringStartsWith('$6$', $oldHash);
        $this->createPasswordUser($I, $oldHash);
        $this->loginAsPasswordUser($I);

        $hash = $I->grabRowsFromSql('SELECT password FROM user WHERE login = ?', [self::PASSWORD_LOGIN])[0]['password'];
        $I->assertNotSame($oldHash, $hash);
        $I->assertTrue(password_verify(self::PASSWORD, $hash));
        $I->assertFalse(password_needs_rehash($hash, PASSWORD_DEFAULT));
    }

    public function tryToLoginWithPasswordHashAndRememberSession(AcceptanceTester $I): void
    {
        $passwordHash = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
        $this->createPasswordUser($I, $passwordHash);
        $this->loginAsPasswordUser($I);

        $cookie = (string)$I->grabCookie('asft');
        $I->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $cookie);
        $I->assertSame([['token' => hash('sha256', $cookie)]], $I->grabRowsFromSql(
            'SELECT a.token FROM user_auth a JOIN user u ON u.user_id = a.user_id WHERE u.login = ?',
            [self::PASSWORD_LOGIN]
        ));
        $I->assertSame([['password' => $passwordHash]], $I->grabRowsFromSql(
            'SELECT password FROM user WHERE login = ?',
            [self::PASSWORD_LOGIN]
        ));

        $I->resetCookie('PHPSESSID');
        $I->amOnPage('/admin');
        $I->seeElement('.menu');
        $I->amOnPage('/admin/logout');
        $I->dontSeeCookie('asft');
        $I->amOnPage('/admin');
        $I->seeElement('input[name="login[login]"]');
        $I->dontSeeLogProblems();
    }

    public function tryToRejectPasswordLoginOfDisabledUserOrRole(AcceptanceTester $I): void
    {
        $this->createAdminWithTestRole($I);
        foreach ([[0, 1], [1, 0]] as [$activeUser, $activeRole]) {
            $I->runSql('UPDATE user SET active = ? WHERE login = ?', [$activeUser, self::PASSWORD_LOGIN]);
            $I->runSql('UPDATE user_role SET active = ? WHERE alias = ?', [$activeRole, self::ROLE_ALIAS]);
            $I->amOnPage('/admin');
            $I->fillField('login[login]', self::PASSWORD_LOGIN);
            $I->fillField('login[password]', self::PASSWORD);
            $I->click('Войти');
            $I->waitForText('Неверный логин или пароль', 10, '.notice');
            $I->dontSeeElement('.menu');
        }
        $I->dontSeeLogProblems();
    }

    public function tryToStopAuthenticatingAfterUserOrRoleDeactivation(AcceptanceTester $I): void
    {
        $this->createAdminWithTestRole($I);
        $basic = [CURLOPT_USERPWD => self::PASSWORD_LOGIN . ':' . self::PASSWORD, CURLOPT_HTTPAUTH => CURLAUTH_BASIC];
        $I->assertStringContainsString('class="menu__groups"', $this->requestAdmin($basic));

        foreach ([[0, 1], [1, 0]] as [$activeUser, $activeRole]) {
            $I->runSql('UPDATE user SET active = 1 WHERE login = ?', [self::PASSWORD_LOGIN]);
            $I->runSql('UPDATE user_role SET active = 1 WHERE alias = ?', [self::ROLE_ALIAS]);
            $I->resetCookie('PHPSESSID');
            $I->resetCookie('asft');
            $this->loginAsPasswordUser($I);
            $cookie = (string)$I->grabCookie('asft');
            $I->assertNotEmpty($cookie);
            $I->resetCookie('asft');

            $I->runSql('UPDATE user SET active = ? WHERE login = ?', [$activeUser, self::PASSWORD_LOGIN]);
            $I->runSql('UPDATE user_role SET active = ? WHERE alias = ?', [$activeRole, self::ROLE_ALIAS]);

            $I->amOnPage('/admin');
            $I->seeElement('input[name="login[login]"]');
            $I->dontSeeElement('.menu');

            $remember = $this->requestAdmin([CURLOPT_COOKIE => 'asft=' . $cookie]);
            $I->assertStringContainsString('name="login[login]"', $remember);
            $I->assertStringNotContainsString('set-cookie: asft=', strtolower($remember));
            $I->assertStringContainsString('name="login[login]"', $this->requestAdmin($basic));
        }
        $I->dontSeeLogProblems();
    }

    /**
     * Вход и выход начинают сессию с новым идентификатором; cookie «Запомнить меня» — HttpOnly и SameSite=Lax
     * (по http — без Secure); новый вход в этом браузере отзывает прежний токен, выход — текущий; вход по cookie
     * продлевает запись user_auth и переносит пользователя в сессию
     */
    public function tryToRenewSessionAndRevokeRememberTokens(AcceptanceTester $I): void
    {
        $this->createPasswordUser($I, password_hash(self::PASSWORD, PASSWORD_DEFAULT));
        $jar = (string)tempnam(sys_get_temp_dir(), 'login-jar-');
        try {
            $this->requestSite('/admin', $jar);
            $guestSession = $this->getJarCookie($jar, 'PHPSESSID');
            $I->assertNotEmpty($guestSession);

            $response = $this->postLogin($jar, self::PASSWORD_LOGIN, self::PASSWORD);
            $setCookie = $this->getSetCookie($response, 'asft');
            $I->assertStringContainsString('HttpOnly', $setCookie);
            $I->assertStringContainsString('SameSite=Lax', $setCookie);
            $I->assertStringNotContainsStringIgnoringCase('secure', $setCookie);
            $firstToken = $this->getJarCookie($jar, 'asft');
            $I->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $firstToken);
            $session = $this->getJarCookie($jar, 'PHPSESSID');
            $I->assertNotSame($guestSession, $session);
            $I->assertSame(1, $this->countTokens($I, $firstToken));

            // повторный вход в том же браузере: прежний токен отозван, выдан новый
            $this->postLogin($jar, self::PASSWORD_LOGIN, self::PASSWORD);
            $secondToken = $this->getJarCookie($jar, 'asft');
            $I->assertNotSame($firstToken, $secondToken);
            $I->assertSame(0, $this->countTokens($I, $firstToken));
            $I->assertSame(1, $this->countTokens($I, $secondToken));
            $I->assertNotSame($session, $this->getJarCookie($jar, 'PHPSESSID'));

            // вход по cookie без сессии: пользователь в новой сессии, срок токена продлён от этого входа
            $I->runSql('UPDATE user_auth SET time_last_login = NULL WHERE token = ?', [hash('sha256', $secondToken)]);
            $remember = $this->requestSite('/admin', null, [CURLOPT_COOKIE => 'asft=' . $secondToken]);
            $I->assertStringContainsString('class="menu__groups"', $remember);
            $I->assertNotSame('', $this->getSetCookie($remember, 'PHPSESSID'));
            $I->assertStringContainsString('HttpOnly', $this->getSetCookie($remember, 'asft'));
            $I->assertSame([['prolonged' => 1]], $I->grabRowsFromSql(
                'SELECT time_last_login IS NOT NULL AND time_expires > NOW() + INTERVAL 6 DAY prolonged
                 FROM user_auth WHERE token = ?',
                [hash('sha256', $secondToken)]
            ));

            // выход: токен этого браузера удалён из базы, cookie удалена, идентификатор сессии новый
            $session = $this->getJarCookie($jar, 'PHPSESSID');
            $this->requestSite('/admin/logout', $jar);
            $I->assertSame(0, $this->countTokens($I, $secondToken));
            $I->assertSame('', $this->getJarCookie($jar, 'asft'));
            $I->assertNotSame($session, $this->getJarCookie($jar, 'PHPSESSID'));
            $I->assertStringContainsString('name="login[login]"', $this->requestSite('/admin', $jar));
            // украденная копия cookie после выхода не входит
            $stolen = $this->requestSite('/admin', null, [CURLOPT_COOKIE => 'asft=' . $secondToken]);
            $I->assertStringContainsString('name="login[login]"', $stolen);
        } finally {
            @unlink($jar);
        }
    }

    /**
     * За прокси, который снимает HTTPS: запрос из сети Docker (частный адрес, ConfigBase::$trustedProxies по
     * умолчанию) с X-Forwarded-Proto: https — cookie сессии и «Запомнить меня» с Secure, HttpOnly и SameSite=Lax;
     * последнее значение списка не https — без Secure. Недоверенный адрес — в тесте Unit\Core\RequestHttpsTest
     */
    public function tryToSetSecureCookiesBehindTrustedProxy(AcceptanceTester $I): void
    {
        $this->createPasswordUser($I, password_hash(self::PASSWORD, PASSWORD_DEFAULT));
        $jar = (string)tempnam(sys_get_temp_dir(), 'login-jar-');
        try {
            $guest = $this->requestSite('/admin', null, [CURLOPT_HTTPHEADER => ['X-Forwarded-Proto: https']]);
            $session = $this->getSetCookie($guest, 'PHPSESSID');
            $I->assertStringContainsStringIgnoringCase('; secure', $session);
            $I->assertStringContainsStringIgnoringCase('; HttpOnly', $session);
            $I->assertStringContainsString('SameSite=Lax', $session);

            $spoofed = $this->requestSite('/admin', null, [CURLOPT_HTTPHEADER => ['X-Forwarded-Proto: https, http']]);
            $session = $this->getSetCookie($spoofed, 'PHPSESSID');
            $I->assertNotSame('', $session);
            $I->assertStringNotContainsStringIgnoringCase('secure', $session);
            $I->assertStringContainsString('SameSite=Lax', $session);

            // вход: curl не хранит cookie с Secure, полученные по http, — флаги видны в заголовках ответа
            $page = $this->requestSite('/admin', $jar);
            if (!preg_match('/(?:name="csrf" value|name="csrf-token" content)="([^"]+)"/', $page, $match)) {
                throw new \RuntimeException('CSRF token not found on /admin');
            }
            $fields = ['csrf' => $match[1], 'login' => [
                'login' => self::PASSWORD_LOGIN,
                'password' => self::PASSWORD,
                'remember' => '1',
            ]];
            $response = $this->requestSite('/admin/login?r=%2Fadmin', $jar, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($fields),
                CURLOPT_HTTPHEADER => ['X-Forwarded-Proto: HTTPS'],
            ]);
            foreach (['asft', 'PHPSESSID'] as $name) {
                $setCookie = $this->getSetCookie($response, $name);
                $I->assertStringContainsStringIgnoringCase('; secure', $setCookie, $name);
                $I->assertStringContainsStringIgnoringCase('; HttpOnly', $setCookie, $name);
                $I->assertStringContainsString('SameSite=Lax', $setCookie, $name);
            }
        } finally {
            @unlink($jar);
        }
    }

    /**
     * Защита от перебора: за loginWarnRemaining попыток до блокировки — остаток, после loginMaxFailures неудач
     * вход по логину закрыт и с верным паролем; попытки во время блокировки — одна строка журнала
     */
    public function tryToLockLoginAfterFailures(AcceptanceTester $I): void
    {
        $this->createPasswordUser($I, password_hash(self::PASSWORD, PASSWORD_DEFAULT));
        $config = $this->getSiteConfig();
        $jar = (string)tempnam(sys_get_temp_dir(), 'login-jar-');
        try {
            $page = $this->requestSite('/admin', $jar);
            for ($failure = 1; $failure <= $config->loginMaxFailures; $failure++) {
                $this->postLogin($jar, strtoupper(self::PASSWORD_LOGIN) . ' ', 'wrong-password', false, $page);
                $page = $this->requestSite('/admin', $jar);
                $remaining = $config->loginMaxFailures - $failure;
                if ($remaining === 0) {
                    $I->assertStringContainsString('Слишком много неудачных попыток входа', $page);
                } elseif ($remaining <= $config->loginWarnRemaining) {
                    $warning = 'До временной блокировки входа осталось попыток: ' . $remaining;
                    $I->assertStringContainsString($warning, $page);
                } else {
                    $I->assertStringContainsString(self::WRONG_LOGIN_MESSAGE, $page);
                    $I->assertStringNotContainsString('осталось попыток', $page);
                }
            }

            // верный пароль во время блокировки не впускает
            foreach ([1, 2] as $attempt) {
                $this->postLogin($jar, self::PASSWORD_LOGIN, self::PASSWORD, false, $page);
                $page = $this->requestSite('/admin', $jar);
                $I->assertStringContainsString('name="login[login]"', $page);
                $I->assertStringContainsString('Слишком много неудачных попыток входа', $page);
            }
            $I->assertSame([
                ['success' => 0, 'locked' => 0, 'repeats' => 0, 'total' => $config->loginMaxFailures],
                ['success' => 0, 'locked' => 1, 'repeats' => 1, 'total' => 1],
            ], $I->grabRowsFromSql(
                'SELECT success, locked, MAX(repeats) repeats, COUNT(*) total FROM login_attempt WHERE login = ?
                 GROUP BY success, locked ORDER BY locked',
                [self::PASSWORD_LOGIN]
            ));
        } finally {
            @unlink($jar);
            $I->runSql('DELETE FROM login_attempt WHERE login = ?', [self::PASSWORD_LOGIN]);
        }
    }

    /**
     * Форма входа админки через curl: токен CSRF со страницы админки $page (null — запросить её), затем POST;
     * cookie — в файле $jar
     */
    private function postLogin(
        string $jar,
        string $login,
        string $password,
        bool $isRemember = true,
        ?string $page = null
    ): string {
        $page ??= $this->requestSite('/admin', $jar);
        if (!preg_match('/(?:name="csrf" value|name="csrf-token" content)="([^"]+)"/', $page, $match)) {
            throw new \RuntimeException('CSRF token not found on /admin');
        }
        $fields = ['csrf' => $match[1], 'login' => ['login' => $login, 'password' => $password]];
        if ($isRemember) {
            $fields['login']['remember'] = '1';
        }

        return $this->requestSite('/admin/login?r=%2Fadmin', $jar, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
        ]);
    }

    /**
     * Запрос к сайту с заголовками ответа; $jar — файл cookie (читается и дописывается), null — без него
     */
    private function requestSite(string $path, ?string $jar, array $options = []): string
    {
        $curl = curl_init('http://simflex-site' . $path);
        if ($jar !== null) {
            $options += [CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar];
        }
        curl_setopt_array($curl, $options + [
            CURLOPT_HEADER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT,
        ]);
        $response = curl_exec($curl);
        if (!is_string($response)) {
            throw new \RuntimeException(curl_error($curl));
        }
        // файл cookie записывается при закрытии
        unset($curl);

        return $response;
    }

    /** Значение cookie из файла curl (формат Netscape; HttpOnly — с префиксом #HttpOnly_), '' — нет или удалена */
    private function getJarCookie(string $jar, string $name): string
    {
        foreach (file($jar, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $fields = explode("\t", preg_replace('/^#HttpOnly_/', '', $line));
            if (count($fields) === 7 && $fields[5] === $name) {
                return $fields[6];
            }
        }

        return '';
    }

    /** Заголовок Set-Cookie ответа для cookie $name, '' — нет */
    private function getSetCookie(string $response, string $name): string
    {
        preg_match('/^set-cookie: ' . preg_quote($name, '/') . '=[^\r\n]*/mi', $response, $match);
        return $match[0] ?? '';
    }

    private function countTokens(AcceptanceTester $I, string $token): int
    {
        $rows = $I->grabRowsFromSql('SELECT COUNT(*) total FROM user_auth WHERE token = ?', [hash('sha256', $token)]);
        return (int)$rows[0]['total'];
    }

    /** Конфиг сайта с пределами защиты входа по умолчанию (ConfigBase) */
    private function getSiteConfig(): \App\Config
    {
        require_once codecept_root_dir('config.php');
        return new \App\Config();
    }

    private function requestAdmin(array $options): string
    {
        return $this->requestSite('/admin', null, $options);
    }

    private function createAdminWithTestRole(AcceptanceTester $I): void
    {
        $I->runSql(
            "INSERT INTO user_role SET privilege = 'admin', active = 1, name = 'Codecept login role', alias = ?",
            [self::ROLE_ALIAS]
        );
        $I->runSql(
            "INSERT INTO user_role_privilege (role_id, privilege) SELECT role_id, 'admin' FROM user_role WHERE alias = ?",
            [self::ROLE_ALIAS]
        );
        $I->runSql(
            "INSERT INTO user (role_id, active, login, password, name, code)
             SELECT role_id, 1, ?, ?, 'Codecept password user', '' FROM user_role WHERE alias = ?",
            [self::PASSWORD_LOGIN, password_hash(self::PASSWORD, PASSWORD_DEFAULT), self::ROLE_ALIAS]
        );
    }

    public function tryToOpenAdminWithoutAdminPrivilege(AcceptanceTester $I): void
    {
        // вошедший пользователь без привилегии admin (например, пользователь сайта)
        $token = bin2hex(random_bytes(32));
        $I->runSql(
            "INSERT INTO user_role SET privilege = 'manager', active = 1, name = 'Codecept no admin', alias = ?",
            [self::ROLE_ALIAS]
        );
        $I->runSql(
            "INSERT INTO user_role_privilege (role_id, privilege) SELECT role_id, 'manager' FROM user_role WHERE alias = ?",
            [self::ROLE_ALIAS]
        );
        $I->runSql(
            "INSERT INTO user (role_id, active, login, password, email, name, code)
             SELECT role_id, 1, ?, '', 'noadmin@simflex', 'No admin', '' FROM user_role WHERE alias = ?",
            [self::LOGIN, self::ROLE_ALIAS]
        );
        $I->runSql(
            "INSERT INTO user_auth (user_id, token, time_expires, useragent, ip)
             SELECT user_id, ?, NOW() + INTERVAL 1 DAY, '', '' FROM user WHERE login = ?",
            [hash('sha256', $token), self::LOGIN]
        );

        $I->amOnPage('/admin');
        $I->setCookie('asft', $token);
        $I->amOnPage('/admin');

        $I->see('Недостаточно прав для входа в панель управления');
        $I->dontSeeElement('.menu');
        $I->seeElement('a[href="/admin/logout"]');

        $I->dontSeeLogProblems();
    }

    private function createPasswordUser(AcceptanceTester $I, string $passwordHash, string $login = self::PASSWORD_LOGIN): void
    {
        $I->runSql(
            "INSERT INTO user (role_id, active, login, password, name, code)
             SELECT role_id, 1, ?, ?, 'Codecept password user', '' FROM user_role WHERE alias = 'admin'",
            [$login, $passwordHash]
        );
    }

    private function loginAsPasswordUser(
        AcceptanceTester $I,
        string $login = self::PASSWORD_LOGIN,
        string $adminPath = '/admin'
    ): void {
        $I->amOnPage($adminPath);
        $I->fillField('login[login]', $login);
        $I->fillField('login[password]', self::PASSWORD);
        $I->click('Войти');
        $I->waitForElement('.menu', 10);
    }

    private function cleanup(AcceptanceTester $I): void
    {
        $logins = [self::LOGIN, self::PASSWORD_LOGIN, self::UNDERSCORE_LOGIN];
        $I->runSql('DELETE a FROM user_auth a JOIN user u USING(user_id) WHERE u.login IN (?, ?, ?)', $logins);
        $I->runSql('DELETE FROM login_attempt WHERE login IN (?, ?, ?)', $logins);
        // неудачи по admin (tryToLoginWithWrongPassword) не копятся к пределу попыток с IP браузера тестов
        $I->runSql("DELETE FROM login_attempt WHERE login = 'admin' AND success = 0");
        $I->runSql('DELETE FROM user WHERE login IN (?, ?, ?)', [self::LOGIN, self::PASSWORD_LOGIN, self::UNDERSCORE_LOGIN]);
        $I->runSql('DELETE p FROM user_role_privilege p JOIN user_role r USING(role_id) WHERE r.alias = ?', [self::ROLE_ALIAS]);
        $I->runSql('DELETE FROM user_role WHERE alias = ?', [self::ROLE_ALIAS]);
    }
}
