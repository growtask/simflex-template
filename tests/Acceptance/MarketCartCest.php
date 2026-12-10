<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Список корзины (Figma Market/Cart): меню строки, степпер и сворачивание группы
 */
class MarketCartCest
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

    public function rowMenuQuantityAndGroup(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Cart/CartList');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 15);
        $I->executeJS('const l = document.querySelector(".cart-list"); l.setAttribute("data-test-cart", ""); '
            . 'window.cartEvents = []; ["sf:cart-action", "sf:cart-quantity"].forEach((n) => document.addEventListener('
            . 'n, (e) => window.cartEvents.push([n, e.detail.id, e.detail.action || e.detail.value].join(" ")))); '
            . 'l.scrollIntoView({block: "start", behavior: "instant"})');

        $I->click('[data-test-cart] [data-sf-cart-item="4"] .cart-item__more');
        $I->click('Удалить');
        $I->click('[data-test-cart] [data-sf-cart-item="4"] [data-sf-stepper-step="1"]');
        $I->assertSame(
            ['sf:cart-action 4 remove', 'sf:cart-quantity 4 2'],
            $I->executeJS('return window.cartEvents')
        );

        $I->waitForElementVisible('[data-test-cart] .cart-list__group-body', 5);
        $I->click('[data-test-cart] [data-sf-cart-toggle]');
        $I->waitForElementNotVisible('[data-test-cart] .cart-list__group-body', 5);
        $I->dontSeeLogProblems();
    }
}
