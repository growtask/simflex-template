<?php

namespace Tests\Acceptance\Admin;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverKeys;
use Tests\Support\AcceptanceTester;

/**
 * Одновременная правка записи раздела-таблицы («Настройки сайта → SEO»): пока форма была открыта, запись сохранил
 * кто-то другой — сохранение не затирает его правку молча, а показывает выбор: «Сохранить поверх» или «Открыть их
 * версию»; набранное остаётся в форме
 */
class ConcurrentEditCest
{
    private const SECTION = '/admin/site/seo';
    private const LINK = '/codecept-concurrent';
    private const SAVE = '.edit-bar button[name="submit_save"]';
    private const CONFLICT = '[data-sf-conflict]';
    private const PAGE = '/admin/content/page/?action=form&content_id=1';
    private const EDITABLE = '.form-editor:has(textarea[name="text"]) .ted-ui .ted-ui-editable';

    public function _before(AcceptanceTester $I): void
    {
        $I->runSql('DELETE FROM seo WHERE link = ?', [self::LINK]);
        $I->loginAsDev();
    }

    public function _after(AcceptanceTester $I): void
    {
        $I->runSql('DELETE FROM seo WHERE link = ?', [self::LINK]);
    }

    public function tryToSaveRecordChangedByAnother(AcceptanceTester $I): void
    {
        $I->runSql(
            "INSERT INTO seo SET seo_pid = 0, link = ?, title = 'Исходное', description = '', keywords = '', metatags = ''",
            [self::LINK]
        );
        $id = (int)$I->grabRowsFromSql('SELECT seo_id FROM seo WHERE link = ?', [self::LINK])[0]['seo_id'];
        $title = fn(): string => (string)$I->grabRowsFromSql('SELECT title FROM seo WHERE seo_id = ?', [$id])[0]['title'];

        $I->amOnPage(self::SECTION . '?action=form&seo_id=' . $id);
        $I->waitForElement('input[name="title"]', 10);
        $I->fillField('title', 'Моя правка');
        // тем временем запись сохранил другой сотрудник
        $I->runSql('UPDATE seo SET title = ? WHERE seo_id = ?', ['Правка коллеги', $id]);

        // сохранение не затирает его правку: форма с выбором, набранное — в форме
        $I->submitAndWaitForReload(self::SAVE, self::CONFLICT);
        $I->see('Запись уже изменили', self::CONFLICT);
        $I->seeInField('title', 'Моя правка');
        $I->assertSame('Правка коллеги', $title());
        $I->seeElement(self::CONFLICT . ' a[target="_blank"][href="?action=form&seo_id=' . $id . '"]');
        $I->makeScreenshot('admin-edit-conflict');

        // «Сохранить поверх» — своя правка сохранена, форма остаётся открытой, без выбора
        $I->submitAndWaitForReload(self::CONFLICT . ' button[name="sf_overwrite"]', 'input[name="title"]');
        $I->assertSame('Моя правка', $title());
        $I->dontSeeElement(self::CONFLICT);
        $I->seeInField('title', 'Моя правка');

        // дальше правка идёт от новой версии: обычное сохранение без вопроса
        $I->fillField('title', 'Ещё правка');
        $I->submitAndWaitForReload(self::SAVE, '.table__body');
        $I->assertSame('Ещё правка', $title());
        $I->dontSeeErrors();
        $I->dontSeeLogProblems();
    }

    /** Страница с редактором texted: Ctrl+S (как «Применить») при чужой правке — выбор, свой текст остаётся в редакторе */
    public function tryToSaveTextChangedByAnother(AcceptanceTester $I): void
    {
        $text = fn(): string => (string)$I->grabRowsFromSql('SELECT text FROM content WHERE content_id = 1')[0]['text'];
        $before = $text();
        $mine = 'Мой текст ' . time();
        try {
            $I->amOnPage(self::PAGE);
            $I->waitForElementVisible(self::EDITABLE, 10);
            $I->click(self::EDITABLE);
            $I->pressKey(self::EDITABLE, $mine);
            $I->runSql('UPDATE content SET text = ? WHERE content_id = 1', ['<p>Текст коллеги</p>']);

            $I->executeJS('window.__beforeSubmit = true;');
            $I->executeInSelenium(fn(RemoteWebDriver $driver) => $driver->getKeyboard()
                ->pressKey(WebDriverKeys::CONTROL)->sendKeys('s')->releaseKey(WebDriverKeys::CONTROL));
            $I->waitForJS('return !window.__beforeSubmit && document.readyState === "complete";', 10);
            $I->waitForElementVisible(self::CONFLICT, 10);
            $I->waitForElementVisible(self::EDITABLE, 10);
            $I->see($mine, self::EDITABLE);
            $I->assertSame('<p>Текст коллеги</p>', $text());
            $I->makeScreenshot('admin-edit-conflict-texted');

            $I->submitAndWaitForReload(self::CONFLICT . ' button[name="sf_overwrite"]', self::EDITABLE);
            $I->assertStringContainsString($mine, $text());
            $I->dontSeeElement(self::CONFLICT);
        } finally {
            $I->runSql('UPDATE content SET text = ? WHERE content_id = 1', [$before]);
        }
        $I->dontSeeLogProblems();
    }
}
