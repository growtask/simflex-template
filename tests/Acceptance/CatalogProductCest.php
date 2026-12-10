<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Поведение компонентов Product на витрине /ui (часть 5b плана дизайн-системы): кнопки избранного и сравнения,
 * «В корзину» и счётчик, подписка на поступление, галерея карточки
 */
class CatalogProductCest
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

    private function open(AcceptanceTester $I, string $component): void
    {
        $I->amOnPage('/ui?component=' . $component);
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
    }

    public function favoriteTogglesAndNotifiesPage(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Product/ProductFavorite');
        $I->executeJS('window.__toggles = []; document.addEventListener("sf:product-toggle", (e) => window.__toggles.push(e.detail)); '
            . 'const b = document.querySelector("[data-sf-product-action=favorite][aria-pressed=false]"); b.setAttribute("data-test-fav", ""); '
            . 'b.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-fav]');
        $I->seeElement('[data-test-fav][aria-pressed="true"]');
        $I->assertSame('favorite', $I->executeJS('return window.__toggles[0].kind'));
        $I->assertTrue($I->executeJS('return window.__toggles[0].active === true'));
        $I->click('[data-test-fav]');
        $I->seeElement('[data-test-fav][aria-pressed="false"]');
        $I->dontSeeLogProblems();
    }

    public function cartOpensStepper(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Product/ProductCartSimple');
        $I->executeJS('window.__cart = []; document.addEventListener("sf:product-cart", (e) => window.__cart.push(e.detail)); '
            . 'const r = document.querySelector("[data-sf-product-cart][data-state=static]"); r.setAttribute("data-test-cart", ""); '
            . 'r.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-cart] [data-sf-product-cart-add]');
        $I->waitForJS('return !document.querySelector("[data-test-cart] .product-cart__count").hidden', 5);
        $I->assertSame(1, $I->executeJS('return window.__cart[0].quantity'));
        // «+» увеличивает количество, «−» при единице возвращает кнопку
        $I->click('[data-test-cart] [data-sf-product-cart-step="1"]');
        $I->assertSame('2', $I->executeJS('return document.querySelector("[data-test-cart] [data-sf-product-cart-qty]").textContent'));
        $I->click('[data-test-cart] [data-sf-product-cart-step="-1"]');
        $I->click('[data-test-cart] [data-sf-product-cart-step="-1"]');
        $I->waitForJS('return document.querySelector("[data-test-cart] .product-cart__count").hidden', 5);
        $I->assertSame(0, $I->executeJS('return window.__cart[window.__cart.length - 1].quantity'));
        $I->dontSeeLogProblems();
    }

    public function notifyShowsSuccessAfterEmail(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Product/ProductNotify');
        $I->executeJS('const f = document.querySelector("[data-sf-product-notify] form:not([hidden])"); f.setAttribute("data-test-form", ""); '
            . 'f.scrollIntoView({block: "center", behavior: "instant"})');
        // неверная почта — подписка не отправляется
        $I->fillField('[data-test-form] input[name=email]', 'nope');
        $I->click('[data-test-form] button[type=submit]');
        $I->seeElement('[data-test-form]');
        $I->fillField('[data-test-form] input[name=email]', 'name@example.com');
        $I->click('[data-test-form] button[type=submit]');
        $I->waitForJS('return document.querySelector("[data-test-form]").hidden', 5);
        $I->dontSeeLogProblems();
    }

    public function galleryStepsByArrow(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Product/ProductMain');
        $I->executeJS('const a = document.querySelector("[data-sf-product-step=\"1\"]"); a.setAttribute("data-test-next", ""); '
            . 'document.querySelector("[data-test-next]").closest("[data-sf-product-main]").setAttribute("data-test-card", ""); '
            . 'a.scrollIntoView({block: "center", behavior: "instant"})');
        $I->executeJS('document.querySelector("[data-test-next]").style.opacity = 1');
        $I->click('[data-test-next]');
        $I->assertSame('1', $I->executeJS('return document.querySelector("[data-test-card]").dataset.sfProductIndex'));
        $I->assertSame(1, $I->executeJS('return [...document.querySelectorAll("[data-test-card] [data-sf-product-slide]")].findIndex((s) => s.classList.contains("product-main__slide_active"))'));
        $I->dontSeeLogProblems();
    }
}
