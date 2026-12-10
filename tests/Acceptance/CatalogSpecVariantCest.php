<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Поведение компонентов Spec и Variant на витрине /ui (часть 5d плана дизайн-системы): вкладки и поиск характеристик,
 * копирование значения, выбор варианта, ошибка выбора, фото и единицы таблицы размеров
 */
class CatalogSpecVariantCest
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

    public function specTabsAndSearch(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Spec/SpecModal');
        $I->executeJS('const m = document.querySelector("#spec-modal-default-light"); m.setAttribute("data-test-spec", ""); '
            . 'm.scrollIntoView({block: "start", behavior: "instant"})');
        $visible = 'return [...document.querySelectorAll("[data-test-spec] [data-sf-spec-group]")].filter((g) => !g.hidden)'
            . '.map((g) => g.dataset.group).join()';
        $I->assertSame('0', $I->executeJS($visible));
        $I->click('[data-test-spec] .tab[data-value="1"]');
        $I->assertSame('1', $I->executeJS($visible));
        // поиск идёт по всем группам
        $I->fillField('[data-test-spec] [data-sf-spec-search]', 'гарант');
        $I->assertSame('2', $I->executeJS($visible));
        $I->fillField('[data-test-spec] [data-sf-spec-search]', 'нет такого');
        $I->assertSame('', $I->executeJS($visible));
        $I->assertFalse($I->executeJS('return document.querySelector("[data-test-spec] [data-sf-spec-nothing]").hidden'));
        $I->fillField('[data-test-spec] [data-sf-spec-search]', '');
        $I->executeJS('window.__copied = null; document.addEventListener("sf:spec-copy", (e) => window.__copied = e.detail.value)');
        $I->click('[data-test-spec] [data-group="1"] [data-sf-spec-copy]');
        $I->assertSame('2,4 кг', $I->executeJS('return window.__copied'));
        $I->dontSeeLogProblems();
    }

    public function variantChoiceChangesPriceAndRequiresValue(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Variant/VariantModal');
        $I->executeJS('window.__cart = 0; document.addEventListener("sf:product-cart", () => window.__cart++); '
            . 'const m = document.querySelector("#variant-modal-default-light"); m.setAttribute("data-test-variant", ""); '
            . 'm.scrollIntoView({block: "start", behavior: "instant"})');
        $price = 'return document.querySelector("[data-test-variant] [data-sf-variant-price]:not([hidden]) strong")'
            . '.textContent.replace(/\D/g, "")';
        $I->assertSame('7990', $I->executeJS($price));
        // размер не выбран: ошибка, в корзину не кладётся
        $I->click('[data-test-variant] [data-sf-variant-cart]:not([hidden]) [data-sf-product-cart-add]');
        $I->assertFalse($I->executeJS('return document.querySelector("[data-test-variant] [data-name=size] .variant-choice__error").hidden'));
        $I->assertSame(0, $I->executeJS('return window.__cart'));
        $I->click('[data-test-variant] [data-name=size] label[for$="-1"]');
        $I->assertSame('8490', $I->executeJS($price));
        $I->assertTrue($I->executeJS('return document.querySelector("[data-test-variant] [data-name=size] .variant-choice__error").hidden'));
        $I->click('[data-test-variant] [data-sf-variant-cart]:not([hidden]) [data-sf-product-cart-add]');
        $I->assertSame(1, $I->executeJS('return window.__cart'));
        $I->dontSeeLogProblems();
    }

    public function sizeGuideSwitchesUnits(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Variant/VariantSizeGuide');
        $I->executeJS('const g = document.querySelector("#size-guide-demo-light"); g.setAttribute("data-test-guide", ""); '
            . 'g.scrollIntoView({block: "start", behavior: "instant"})');
        $cell = 'return document.querySelector("[data-test-guide] td[data-cm]").textContent';
        $I->assertSame('88–92', $I->executeJS($cell));
        $I->click('[data-test-guide] .selector-item[data-value="in"]');
        $I->assertSame('34,6–36,2', $I->executeJS($cell));
        $I->dontSeeLogProblems();
    }
}
