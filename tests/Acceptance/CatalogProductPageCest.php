<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Поведение галереи страницы товара и просмотра фото на витрине /ui (часть 5e плана дизайн-системы)
 */
class CatalogProductPageCest
{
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
}
