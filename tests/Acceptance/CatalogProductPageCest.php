<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Поведение галереи страницы товара и просмотра фото на витрине /ui (часть 5e плана дизайн-системы)
 */
class CatalogProductPageCest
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

    public function galleryFlipsAndOpensLightbox(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageGallery');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('document.querySelector("#gallery-fullhd-light").scrollIntoView({block: "start", behavior: "instant"})');
        $counter = 'return document.querySelector("#gallery-fullhd-light [data-sf-gallery-counter]").textContent';

        $I->click('#gallery-fullhd-light [data-sf-gallery-step="1"]');
        $I->assertSame('2 / 12', $I->executeJS($counter));
        $I->click('#gallery-fullhd-light .product-gallery__thumb[data-sf-gallery-go="3"]');
        $I->assertSame('4 / 12', $I->executeJS($counter));

        // окно открывается на том же фото, листается и увеличивается с клавиатуры
        $I->click('#gallery-fullhd-light .product-gallery__zoom');
        $I->waitForElementVisible('#gallery-fullhd-light-lightbox', 5);
        $box = 'return document.querySelector("#gallery-fullhd-light-lightbox [data-sf-lightbox-%s]").textContent';
        $I->assertSame('4 / 12', $I->executeJS(sprintf($box, 'counter')));
        $I->pressKey('#gallery-fullhd-light-lightbox .modal__dialog', \Facebook\WebDriver\WebDriverKeys::ARROW_RIGHT);
        $I->assertSame('5 / 12', $I->executeJS(sprintf($box, 'counter')));
        $I->click('#gallery-fullhd-light-lightbox [data-sf-lightbox-zoom="1"]');
        $I->assertSame('150%', $I->executeJS(sprintf($box, 'value')));
        $I->click('#gallery-fullhd-light-lightbox .modal__close');
        $I->waitForElementNotVisible('#gallery-fullhd-light-lightbox', 5);
        $I->dontSeeLogProblems();
    }

    public function choiceShowsValueAndBuyAddsToCart(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageChoice');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('document.querySelector(".product-choice").setAttribute("data-test-choice", ""); '
            . 'document.querySelector(".product-choice").scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-choice] label[for$="-1"]');
        $I->assertSame('2', $I->executeJS('return document.querySelector("[data-test-choice] [data-sf-product-choice-value]").textContent'));

        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageBuy');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('window.__buy = 0; document.addEventListener("sf:product-buy", () => window.__buy++); '
            . 'const b = document.querySelector(".product-buy"); b.setAttribute("data-test-buy", ""); '
            . 'b.scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-buy] [data-sf-buy-now]');
        $I->assertSame(1, $I->executeJS('return window.__buy'));
        $I->click('[data-test-buy] [data-sf-product-cart-add]');
        $I->waitForElementVisible('[data-test-buy] [data-sf-product-cart-qty]', 5);
        $I->dontSeeLogProblems();
    }

    public function infoSwitchesTabsAndOpensWindow(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageInfo');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('document.querySelector(".product-info").scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('#info-light-default-specs-tab');
        $I->assertTrue($I->executeJS('return document.getElementById("info-light-default-about").hidden '
            . '&& !document.getElementById("info-light-default-specs").hidden'));

        $I->executeJS('document.querySelector("[data-modal=info-window-light-about]").scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-modal="info-window-light-about"]');
        $I->waitForElementVisible('#info-window-light-about', 5);
        $I->dontSeeLogProblems();
    }

    public function shareStoresAndBundleReact(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPagePanel');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('const p = document.querySelector(".product-panel"); p.setAttribute("data-test-panel", ""); '
            . 'p.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-panel] [data-sf-share]');
        $I->waitForElementVisible('[data-test-panel] .product-share', 5);
        $I->pressKey('body', \Facebook\WebDriver\WebDriverKeys::ESCAPE);
        $I->waitForElementNotVisible('[data-test-panel] .product-share', 5);

        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageStores');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('const s = document.querySelector(".product-stores"); s.setAttribute("data-test-stores", ""); '
            . 's.scrollIntoView({block: "start", behavior: "instant"})');
        $I->fillField('[data-test-stores] .product-stores__search', 'парк');
        $I->assertSame(1, $I->executeJS('return document.querySelectorAll("[data-test-stores] .product-stores__store:not([hidden])").length'));

        $I->amOnPage('/ui?component=Catalog/ProductPage/ProductPageBundle');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 10);
        $I->executeJS('window.__ids = null; document.addEventListener("sf:bundle-add", (e) => window.__ids = e.detail.ids.join(",")); '
            . 'const b = document.querySelector(".product-bundle"); b.setAttribute("data-test-bundle", ""); '
            . 'b.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-bundle] .product-bundle__input[value="2"]');
        $I->click('[data-test-bundle] [data-sf-bundle-add]');
        $I->assertSame('1,3', $I->executeJS('return window.__ids'));
        $I->dontSeeLogProblems();
    }
}
