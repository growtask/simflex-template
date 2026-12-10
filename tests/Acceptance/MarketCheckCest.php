<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Чек корзины (Figma Market/Cart): согласие включает кнопку оформления, промокод сообщает код
 */
class MarketCheckCest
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

    public function agreementAndPromocode(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Cart/CartCheck');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 15);
        $I->executeJS('const c = document.querySelector(".cart-check"); c.setAttribute("data-test-check", ""); '
            . 'window.cartEvents = []; ["sf:cart-checkout", "sf:cart-promocode"].forEach((n) => document'
            . '.addEventListener(n, (e) => window.cartEvents.push([n, e.detail.code || ""].join(" ").trim()))); '
            . 'c.scrollIntoView({block: "center", behavior: "instant"})');
        $button = '[data-test-check] [data-sf-cart-checkout]';

        $I->seeElement($button . '[disabled]');
        $I->click('[data-test-check] .checkbox__custom');
        $I->dontSeeElement($button . '[disabled]');
        $I->click($button);

        $I->executeJS('const f = document.querySelector("[data-sf-cart-promocode=off]"); f.closest("details").open = true; '
            . 'f.setAttribute("data-test-code", ""); f.scrollIntoView({block: "center", behavior: "instant"})');
        $I->fillField('[data-test-code] input', 'SALE');
        $I->click('Применить', '[data-test-code]');
        $I->assertSame(['sf:cart-checkout', 'sf:cart-promocode SALE'], $I->executeJS('return window.cartEvents'));
        $I->dontSeeLogProblems();
    }
}
