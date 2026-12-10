<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Унаследованные методы
 * @method void wantTo($text)
 * @method void wantToTest($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 *
 * @SuppressWarnings(PHPMD)
*/
class AcceptanceTester extends \Codeception\Actor
{
    use _generated\AcceptanceTesterActions;

    /** Заголовок страницы /ui, которую создаёт тест (по нему тест её и удаляет) */
    private const UI_SHOWCASE_TITLE = 'Codecept UI';

    /**
     * Здесь объявляются свои действия
     */

    /**
     * Входит в админку под учётной записью admin из начальных данных
     */
    public function loginAsAdmin(string $adminPath = '/admin'): void
    {
        $this->loginAs('admin', $adminPath);
    }

    /**
     * Сегодняшний файл лога относительно корня проекта
     */
    public function logFile(): string
    {
        return 'log/' . date('Y-m-d') . '.log';
    }

    /**
     * Проверяет, что на странице нет ошибок PHP
     */
    public function dontSeeErrors(): void
    {
        foreach (['Fatal', 'error', 'Warning', 'Notice'] as $text) {
            $this->dontSee($text);
        }
    }

    /**
     * Проверяет, что за тест в лог не попало ничего уровня warning и выше (лог очищается перед каждым тестом)
     *
     * @param string[]|string $expected Массив подстрок — такие строки лога не считаются проблемой; строка — одно ожидаемое предупреждение (ровно одно, «Ожидаемые тестом записи (подстроки): такие строки лога не считаются проблемой
     */
    public function dontSeeLogProblems(array|string $expected = []): void
    {
        clearstatcache();
        $file = $this->logFile();
        $log = is_file($file) ? (string)file_get_contents($file) : '';
        $expectedWarning = is_string($expected) ? $expected : null;
        if (is_array($expected) && $expected) {
            $log = implode("\n", array_filter(explode("\n", $log), static fn(string $line): bool => !array_filter(
                $expected,
                static fn(string $text): bool => str_contains($line, $text)
            )));
        }

        if ($expectedWarning !== null) {
            $pattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} \[warning\] '
                . preg_quote($expectedWarning, '/') . '[^\r\n]*\R?/m';
            $log = (string)preg_replace($pattern, '', $log, 1, $matched);
            $this->assertSame(1, $matched, "Expected warning in $file: $expectedWarning");
        }

        foreach (['[error]', '[critical]', '[emergency]', '[warning]'] as $level) {
            $this->assertStringNotContainsString($level, $log, "Found $level in $file");
        }
    }

    /**
     * Входит в админку под учётной записью dev из начальных данных (полная привилегия "dev")
     */
    public function loginAsDev(): void
    {
        $this->loginAs('dev');
    }

    /**
     * Нажимает кнопку отправки формы и ждёт, пока перезагруженная страница будет готова,
     * чтобы следующие проверки не попали на элементы выгружаемой страницы
     */
    public function submitAndWaitForReload(string $button, string $waitFor): void
    {
        $I = $this;
        // скрипты формы должны инициализироваться до клика, иначе отправка может потеряться
        $I->waitForJS('return document.readyState === "complete";', 10);
        $I->waitForElementClickable($button, 10);
        $I->executeJS('window.__beforeSubmit = true;');
        $I->click($button);
        $I->waitForJS('return !window.__beforeSubmit && document.readyState === "complete";', 10);
        $I->waitForElement($waitFor, 10);
    }

    /**
     * XPath собственного выпадающего списка админки (внешние ключи, выбор из реестра) по имени его скрытого поля
     */
    public function dropdown(string $name): string
    {
        return '//input[@name="' . $name . '"]/ancestor::div[@data-sf-dropdown][1]';
    }

    /**
     * XPath пункта собственного выпадающего списка по его значению
     */
    public function dropdownItem(string $name, string $value): string
    {
        return $this->dropdown($name) . '//*[contains(@class, "dropdown__option") and @data-value="' . $value . '"]';
    }

    /**
     * Выбирает значение в собственном выпадающем списке админки
     */
    public function chooseInDropdown(string $name, int|string $value): void
    {
        $I = $this;
        $I->click($I->dropdown($name) . '//button[@data-sf-dropdown-trigger]');
        $I->click($I->dropdownItem($name, (string)$value));
        $I->seeInField('input[name="' . $name . '"]', (string)$value);
    }

    private function loginAs(string $login, string $adminPath = '/admin'): void
    {
        $I = $this;
        $I->amOnPage($adminPath);
        $I->fillField('login[login]', $login);
        $I->fillField('login[password]', '12345');
        $I->click('Войти');
        $I->waitForElement('.menu', 10);
    }

    /**
     * Страница витрины UI /ui (шаблон ui): её создают в админке вручную, миграции её не добавляют. Тест создаёт
     * свою страницу, если адрес свободен; убирает её removeUiShowcasePage()
     */
    public function haveUiShowcasePage(): void
    {
        if ($this->grabRowsFromSql("SELECT content_id FROM content WHERE path = '/ui'")) {
            return;
        }
        $this->runSql(
            "INSERT INTO content SET pid = NULL, active = 1, date = '2024-01-01', title = ?, alias = 'ui', path = '/ui',"
            . " short = '', text = '', params = '', file = '', photo = '', template = 'ui', npp = 0",
            [self::UI_SHOWCASE_TITLE]
        );
    }

    /** Убрать страницу витрины, созданную haveUiShowcasePage(); страницу из админки не трогает */
    public function removeUiShowcasePage(): void
    {
        $this->runSql("DELETE FROM content WHERE path = '/ui' AND title = ?", [self::UI_SHOWCASE_TITLE]);
    }

    /**
     * Прямой доступ к БД для подготовки и очистки данных теста (например, сброс значения, которое
     * ненадёжно вводить через WebDriver, вроде нелатинского текста после перехода по странице).
     */
    public function runSql(string $sql, array $params = []): void
    {
        $this->pdo()->prepare($sql)->execute($params);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function grabRowsFromSql(string $sql, array $params = []): array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    private function pdo(): \PDO
    {
        return new \PDO(
            'mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';dbname=' . (getenv('DB_NAME') ?: 'simflex') . ';charset=utf8mb4',
            getenv('DB_USER') ?: 'simflex',
            getenv('DB_PASS') ?: 'simflex'
        );
    }
}
