<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Отзывы и вопросы (Figma Market/Reviews, Questions): выбор оценки, фильтры, подписка и отправка форм
 */
class MarketReviewCest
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

    public function formRatingAndSubmit(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Reviews/ReviewForm');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 15);
        $I->executeJS('const f = document.querySelector(".review-form"); f.setAttribute("data-test-form", ""); '
            . 'window.reviewEvents = []; document.addEventListener("sf:review-submit", '
            . '(e) => window.reviewEvents.push(e.detail.kind + " " + e.detail.data.get("rating"))); '
            . 'f.querySelector("input[name=rating][value=\"4\"]").checked = false; '
            . 'f.querySelector("button[type=submit]").scrollIntoView({block: "center", behavior: "instant"})');

        $I->click('[data-test-form] button[type=submit]');
        $I->see('Поставьте оценку', '[data-test-form]');
        $I->executeJS('document.querySelector("[data-test-form] .review-choice")'
            . '.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-form] .review-choice__star:has(input[value="3"])');
        $I->see('3/5', '[data-test-form]');
        $I->executeJS('document.querySelector("[data-test-form] input[name=consent]").checked = true; '
            . 'document.querySelector("[data-test-form]").requestSubmit()');
        $I->assertSame(['review 3'], $I->executeJS('return window.reviewEvents'));
        $I->dontSeeLogProblems();
    }

    public function blockFiltersAndModalPhotos(AcceptanceTester $I): void
    {
        $I->amOnPage('/ui?component=Market/Reviews/ReviewBlock');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 15);
        $I->executeJS('const b = document.querySelector(".review-block"); b.setAttribute("data-test-block", ""); '
            . 'window.reviewEvents = []; ["sf:review-filter", "sf:review-vote"].forEach((n) => '
            . 'document.addEventListener(n, (e) => window.reviewEvents.push([n, e.detail.filter || e.detail.vote]'
            . '.join(" ")))); b.querySelector(".review-block__filters")'
            . '.scrollIntoView({block: "center", behavior: "instant"})');

        $I->click('[data-test-block] [data-sf-review-filter="photo"]');
        $I->seeElement('[data-test-block] [data-sf-review-filter="photo"][aria-pressed="true"]');
        $I->seeElement('[data-test-block] [data-sf-review-filter="all"][aria-pressed="false"]');
        $I->executeJS('document.querySelector("[data-test-block] [data-sf-review-vote=up]").click()');
        $I->assertSame(
            ['sf:review-filter photo', 'sf:review-vote up'],
            $I->executeJS('return window.reviewEvents')
        );

        $I->amOnPage('/ui?component=Market/Reviews/ReviewModal');
        $I->waitForJS('return !!(window.SfUi && window.SfUi.core) && document.readyState === "complete"', 15);
        $I->executeJS('const w = document.querySelector(".review-window__body"); w.setAttribute("data-test-window", ""); '
            . 'w.scrollIntoView({block: "center", behavior: "instant"})');
        $I->click('[data-test-window] [data-sf-review-slide="-1"]');
        $I->see('9/9', '[data-test-window]');
        $I->click('[data-test-window] .review__image[data-sf-review-photo="2"]');
        $I->see('3/9', '[data-test-window]');
        $I->dontSeeLogProblems();
    }
}
