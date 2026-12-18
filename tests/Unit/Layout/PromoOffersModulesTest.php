<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\Offers\OfferExit\Layout as OfferExit;
use Simflex\Core\Layout\Components\Promo\Offers\OfferReferral\Layout as OfferReferral;
use Simflex\Core\Layout\Components\Promo\Offers\OfferReferral\OfferReferralState;
use Simflex\Core\Layout\Components\Promo\Offers\OfferSubscribe\Layout as OfferSubscribe;
use Simflex\Core\Layout\Components\Promo\Offers\OfferSubscribe\OfferSubscribeState;
use Simflex\Core\Layout\Components\Promo\Offers\OfferSurvey\Layout as OfferSurvey;
use Simflex\Core\Layout\Components\Promo\Offers\OfferSurvey\OfferSurveyState;
use Simflex\Core\System\Container;

/**
 * Отрисовка модулей окон Promo/Offers (subscribe, survey, exit) и карточки referral
 */
class PromoOffersModulesTest extends Unit
{
    private mixed $config = null;

    protected function _before(): void
    {
        $this->config = Container::get('config');
        Container::set('config', (object)['theme' => 'default']);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
    }

    public function testSubscribeStates(): void
    {
        $this->assertSame('', OfferSubscribe::drawOfferSubscribe());

        $coupon = ['code' => 'WELCOME10', 'title' => '−10%', 'terms' => 'до 31.12'];
        $default = OfferSubscribe::drawOfferSubscribe(title: 'T', coupon: $coupon);
        $this->assertStringContainsString('offer-subscribe-state_default', $default);
        $this->assertStringContainsString('name="email"', $default);
        $this->assertStringContainsString('name="consent"', $default);
        $this->assertStringContainsString('data-offer-subscribe-result', $default);
        $this->assertMatchesRegularExpression('~data-offer-subscribe-result[^>]*hidden~', $default);

        $error = OfferSubscribe::drawOfferSubscribe(title: 'T', state: OfferSubscribeState::Error, email: 'a@', error: 'Плохо');
        $this->assertStringContainsString('text-input_error', $error);
        $this->assertStringContainsString('Плохо', $error);

        $success = OfferSubscribe::drawOfferSubscribe(title: 'T', coupon: $coupon, state: OfferSubscribeState::Success, email: 'a<b@x.ru');
        $this->assertStringContainsString('Промокод отправили на a&lt;b@x.ru', $success);
        $this->assertStringContainsString('WELCOME10', $success);
        $this->assertMatchesRegularExpression('~data-offer-subscribe-form-view[^>]*hidden~', $success);
    }

    public function testSurveyStates(): void
    {
        $this->assertSame('', OfferSurvey::drawOfferSurvey());

        $default = OfferSurvey::drawOfferSurvey(title: 'Как?');
        $this->assertSame(5, substr_count($default, 'role="radio"'));
        $this->assertStringNotContainsString('offer-survey__star_on', $default);
        $this->assertMatchesRegularExpression('~data-offer-survey-form[^>]*hidden~', $default);

        $rated = OfferSurvey::drawOfferSurvey(title: 'Как?', state: OfferSurveyState::Rated);
        $this->assertSame(4, substr_count($rated, 'offer-survey__star_on'));
        $this->assertStringContainsString('aria-checked="true"', $rated);

        $error = OfferSurvey::drawOfferSurvey(title: 'Как?', state: OfferSurveyState::Error, rating: 2, error: 'Сбой');
        $this->assertSame(2, substr_count($error, 'offer-survey__star_on'));
        $this->assertStringContainsString('Сбой', $error);

        $sent = OfferSurvey::drawOfferSurvey(title: 'Как?', state: OfferSurveyState::Sent);
        $this->assertStringContainsString('Спасибо!', $sent);
        $this->assertMatchesRegularExpression('~data-offer-survey-view[^>]*hidden~', $sent);
    }

    public function testExit(): void
    {
        $this->assertSame('', OfferExit::drawOfferExit());

        $html = OfferExit::drawOfferExit(title: 'Постойте', coupon: ['code' => 'A<1', 'title' => 'T'], modalId: 'exit', delay: 3);
        $this->assertStringContainsString('data-offer-exit-modal="exit"', $html);
        $this->assertStringContainsString('data-offer-exit-delay="3"', $html);
        $this->assertStringContainsString('data-offer-coupon-copy="A&lt;1"', $html);
        $this->assertStringContainsString('data-offer-exit-decline', $html);

        $plain = OfferExit::drawOfferExit(title: 'Постойте');
        $this->assertStringNotContainsString('data-offer-exit-modal', $plain);
        $this->assertStringNotContainsString('offer-coupon', $plain);
    }

    public function testReferral(): void
    {
        $this->assertSame('', OfferReferral::drawOfferReferral(title: 'T'));
        $this->assertSame('', OfferReferral::drawOfferReferral(link: 'x'));

        $html = OfferReferral::drawOfferReferral(
            title: 'T',
            link: 'simflex.shop/r/a',
            stats: [['value' => 3, 'label' => 'друзей'], ['value' => 5, 'label' => 'б'], ['value' => 9, 'label' => 'лишняя']],
        );
        $this->assertStringContainsString('data-link="https://simflex.shop/r/a"', $html);
        $this->assertStringContainsString('mailto:?body=', $html);
        $this->assertSame(2, substr_count($html, 'class="offer-referral__stat"'));
        $this->assertStringContainsString('data-offer-referral-close', $html);
        $this->assertStringNotContainsString('data-offer-referral-close', OfferReferral::drawOfferReferral(title: 'T', link: 'x', closable: false));

        $copied = OfferReferral::drawOfferReferral(title: 'T', link: 'x', state: OfferReferralState::Copied);
        $this->assertStringContainsString('offer-referral-state_copied', $copied);
        $this->assertStringContainsString('>Скопировано<', $copied);
    }
}
