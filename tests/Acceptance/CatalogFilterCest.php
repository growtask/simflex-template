<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Поведение компонентов Filter и Listing на витрине /ui (часть 5c плана дизайн-системы): раскрытие и сброс группы, поиск и
 * «Показать ещё» в списке значений, быстрый фильтр, сортировка, теги панели, переключение вида списка
 */
class CatalogFilterCest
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

    public function groupFoldsAndResets(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Filter/FilterCheck');
        $I->executeJS('const g = document.querySelector("[data-sf-filter-group]"); g.setAttribute("data-test-group", ""); '
            . 'g.scrollIntoView({block: "center", behavior: "instant"}); window.__changes = 0; '
            . 'document.addEventListener("sf:filter-change", () => window.__changes++)');
        // в демо одно значение выбрано: «Сбросить» видна
        $I->assertTrue($I->executeJS('return !document.querySelector("[data-test-group] [data-sf-filter-reset]").hidden'));
        $I->click('[data-test-group] [data-sf-filter-reset]');
        $I->assertSame(0, $I->executeJS('return document.querySelectorAll("[data-test-group] input:checked").length'));
        $I->assertTrue($I->executeJS('return document.querySelector("[data-test-group] [data-sf-filter-reset]").hidden'));
        $I->assertTrue($I->executeJS('return window.__changes > 0'));
        // клик по названию сворачивает группу
        $I->click('[data-test-group] .filter-selector__toggle');
        $I->assertTrue($I->executeJS('return document.querySelector("[data-test-group] .filter-selector__body").hidden'));
        $I->assertSame('false', $I->executeJS('return document.querySelector("[data-test-group] .filter-selector__toggle").getAttribute("aria-expanded")'));
        $I->click('[data-test-group] .filter-selector__toggle');
        $I->assertFalse($I->executeJS('return document.querySelector("[data-test-group] .filter-selector__body").hidden'));
        $I->dontSeeLogProblems();
    }

    public function checkListSearchesAndShowsMore(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Filter/FilterCheck');
        $I->executeJS('const g = document.querySelector("[data-sf-filter-check][data-limit=\"5\"]"); g.setAttribute("data-test-check", ""); '
            . 'g.scrollIntoView({block: "center", behavior: "instant"})');
        $visible = 'return [...document.querySelectorAll("[data-test-check] .filter-check__item")].filter((i) => !i.hidden).length';
        $I->assertSame(5, $I->executeJS($visible));
        $I->click('[data-test-check] [data-sf-filter-more]');
        $I->assertSame(8, $I->executeJS($visible));
        // поиск: при запросе видны все совпадения, «Показать ещё» не нужна
        $I->fillField('[data-test-check] [data-sf-filter-search]', 'maki');
        $I->assertSame(1, $I->executeJS($visible));
        $I->fillField('[data-test-check] [data-sf-filter-search]', 'нет такого');
        $I->assertSame(0, $I->executeJS($visible));
        $I->assertTrue($I->executeJS('return !document.querySelector("[data-test-check] [data-sf-filter-nothing]").hidden'));
        $I->dontSeeLogProblems();
    }

    public function fastOpensAndApplies(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Filter/FilterFast');
        $I->executeJS('window.__apply = 0; document.addEventListener("sf:filter-apply", () => window.__apply++); '
            . 'const f = document.querySelector("[data-sf-filter-fast]"); f.setAttribute("data-test-fast", ""); '
            . 'f.scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-fast] [data-sf-fast-toggle]');
        $I->assertSame('true', $I->executeJS('return document.querySelector("[data-test-fast] [data-sf-fast-toggle]").getAttribute("aria-expanded")'));
        $I->assertFalse($I->executeJS('return document.querySelector("[data-test-fast] .filter-fast__pop").hidden'));
        $I->click('[data-test-fast] [data-sf-fast-apply]');
        $I->assertTrue($I->executeJS('return document.querySelector("[data-test-fast] .filter-fast__pop").hidden'));
        $I->assertSame(1, $I->executeJS('return window.__apply'));
        $I->dontSeeLogProblems();
    }

    public function sortChoosesOption(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Filter/FilterSort');
        $I->executeJS('window.__sort = null; document.addEventListener("sf:filter-sort", (e) => window.__sort = e.detail); '
            . 'const s = document.querySelector("[data-sf-filter-sort]"); s.setAttribute("data-test-sort", ""); '
            . 'document.querySelector("[data-test-sort] [data-value=\"new\"]").setAttribute("data-test-option", ""); '
            . 's.scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-sort] [data-sf-sort-toggle]');
        $I->assertFalse($I->executeJS('return document.querySelector("[data-test-sort] .filter-sort__pop").hidden'));
        $I->click('[data-test-option]');
        $I->assertSame('new', $I->executeJS('return window.__sort.value'));
        $I->assertSame('new', $I->executeJS('return document.querySelector("[data-test-sort] input[type=hidden]").value'));
        $I->assertTrue($I->executeJS('return document.querySelector("[data-test-sort] .filter-sort__pop").hidden'));
        $I->dontSeeLogProblems();
    }

    public function panelRemovesTags(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Filter/FilterPanel');
        $I->executeJS('window.__removed = []; document.addEventListener("sf:filter-tag-remove", (e) => window.__removed.push(e.detail.value)); '
            . 'const p = document.querySelector("[data-sf-filter-panel]"); p.setAttribute("data-test-panel", ""); '
            . 'p.scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-panel] [data-value="bosch"] .tag__close');
        $I->assertSame('bosch', $I->executeJS('return window.__removed[0]'));
        $I->assertSame(0, $I->executeJS('return document.querySelectorAll("[data-test-panel] [data-value=\"bosch\"]").length'));
        $I->dontSeeLogProblems();
    }

    public function listingViewSwitches(AcceptanceTester $I): void
    {
        $this->open($I, 'Catalog/Listing/ListingHead');
        $I->executeJS('window.__view = null; document.addEventListener("sf:listing-view", (e) => window.__view = e.detail.view); '
            . 'const h = document.querySelector("[data-sf-listing-head][data-view=grid]"); h.setAttribute("data-test-head", ""); '
            . 'h.scrollIntoView({block: "start", behavior: "instant"})');
        $I->click('[data-test-head] .selector-item[data-value="list"]');
        $I->assertSame('list', $I->executeJS('return window.__view'));
        $I->assertSame('list', $I->executeJS('return document.querySelector("[data-test-head]").dataset.view'));
        $I->dontSeeLogProblems();
    }
}
