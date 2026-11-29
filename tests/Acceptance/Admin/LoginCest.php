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

    private function requestAdmin(array $options): string
    {
        $curl = curl_init('http://simflex-site/admin');
        curl_setopt_array($curl, $options + [CURLOPT_HEADER => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        $response = curl_exec($curl);
        if (!is_string($response)) {
            throw new \RuntimeException(curl_error($curl));
        }

        return $response;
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
        $I->runSql('DELETE FROM user WHERE login IN (?, ?, ?)', [self::LOGIN, self::PASSWORD_LOGIN, self::UNDERSCORE_LOGIN]);
        $I->runSql('DELETE p FROM user_role_privilege p JOIN user_role r USING(role_id) WHERE r.alias = ?', [self::ROLE_ALIAS]);
        $I->runSql('DELETE FROM user_role WHERE alias = ?', [self::ROLE_ALIAS]);
    }
}
