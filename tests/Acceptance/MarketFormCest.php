<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Формы входа и регистрации (Figma Market/Form): надёжность пароля, проверка перед отправкой, подсказка почты
 */
class MarketFormCest
{
    public function _before(AcceptanceTester $I): void
    {
        $I->haveUiShowcasePage();
    }

    public function _after(AcceptanceTester $I): void
    {
        $I->removeUiShowcasePage();
    }

    public function _failed(AcceptanceTester $I): void
    {
        $I->removeUiShowcasePage();
    }

    public function passwordStrengthAndCheck(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Form/FormNewPassword');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('const f = document.querySelector(".market-form"); f.setAttribute("data-test-form", ""); '
            . 'f.scrollIntoView({block: "start", behavior: "instant"})');
        $I->fillField('[data-test-form] input[name=password]', 'Abcdefg1');
        $I->see('Надёжная', '[data-test-form]');
        $I->fillField('[data-test-form] input[name=password_repeat]', 'other');
        $I->click('Обновить пароль', '[data-test-form]');
        $I->see('Пароли не совпадают', '[data-test-form] [data-sf-form-alert]');
        $I->dontSeeLogProblems();
    }

    public function emailSuggestion(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Form/FormLogin');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('const f = document.querySelector(".market-form"); f.setAttribute("data-test-form", ""); '
            . 'f.scrollIntoView({block: "start", behavior: "instant"})');
        $I->fillField('[data-test-form] input[type=email]', 'name@gmail.co');
        $I->click('name@gmail.com?', '[data-test-form]');
        $I->seeInField('[data-test-form] input[type=email]', 'name@gmail.com');
        $I->dontSeeLogProblems();
    }
}
