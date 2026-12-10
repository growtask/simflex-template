<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Сравнение товаров (Figma Catalog/Compare): «Только отличия», сворачивание раздела и прокрутка столбцов
 */
class CatalogCompareCest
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

    public function differencesSectionsAndColumns(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Catalog/Compare/ComparePanel');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('const p = document.querySelector("[data-sf-compare]"); p.setAttribute("data-test-compare", ""); '
            . 'p.scrollIntoView({block: "start", behavior: "instant"})');
        $same = 'return getComputedStyle(document.querySelector("[data-test-compare] [data-same]")).display';

        $I->executeJS('document.querySelector("[data-test-compare] [data-sf-compare-diff]").click()');
        $I->assertSame('none', $I->executeJS($same));

        $I->executeJS('document.querySelector("[data-test-compare] [data-sf-compare-next]").click()');
        // все видимые блоки столбцов прокручены вместе
        $I->waitForJS('const t = [...document.querySelectorAll("[data-test-compare] [data-sf-compare-track]")]'
            . '.filter((x) => x.offsetWidth); return t.length > 1 && t.every((x) => x.scrollLeft > 100)', 10);

        $I->click('[data-test-compare] [data-sf-compare-toggle]');
        $I->waitForElementNotVisible('[data-test-compare] .compare-section__body', 5);
        $I->dontSeeLogProblems();
    }
}
