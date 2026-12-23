<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersExit\Layout as PromoOffersExit;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersReferral\Layout as PromoOffersReferral;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersReferral\PromoOffersReferralState;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersSubscribe\Layout as PromoOffersSubscribe;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersSubscribe\PromoOffersSubscribeState;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersSurvey\Layout as PromoOffersSurvey;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersSurvey\PromoOffersSurveyState;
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
        $this->assertSame('', PromoOffersSubscribe::drawPromoOffersSubscribe());

        $coupon = ['code' => 'WELCOME10', 'title' => '−10%', 'terms' => 'до 31.12'];
        $default = PromoOffersSubscribe::drawPromoOffersSubscribe(title: 'T', coupon: $coupon);
        $this->assertStringContainsString('offer-subscribe-state_default', $default);
        $this->assertStringContainsString('name="email"', $default);
        $this->assertStringContainsString('name="consent"', $default);
        $this->assertStringContainsString('data-offer-subscribe-result', $default);
        $this->assertMatchesRegularExpression('~data-offer-subscribe-result[^>]*hidden~', $default);

        $error = PromoOffersSubscribe::drawPromoOffersSubscribe(title: 'T', state: PromoOffersSubscribeState::Error, email: 'a@', error: 'Плохо');
        $this->assertStringContainsString('text-input_error', $error);
        $this->assertStringContainsString('Плохо', $error);

        $success = PromoOffersSubscribe::drawPromoOffersSubscribe(title: 'T', coupon: $coupon, state: PromoOffersSubscribeState::Success, email: 'a<b@x.ru');
        $this->assertStringContainsString('Промокод отправили на a&lt;b@x.ru', $success);
        $this->assertStringContainsString('WELCOME10', $success);
        $this->assertMatchesRegularExpression('~data-offer-subscribe-form-view[^>]*hidden~', $success);
    }

    public function testSurveyStates(): void
    {
        $this->assertSame('', PromoOffersSurvey::drawPromoOffersSurvey());

        $default = PromoOffersSurvey::drawPromoOffersSurvey(title: 'Как?');
        $this->assertSame(5, substr_count($default, 'role="radio"'));
        $this->assertStringNotContainsString('offer-survey__star_on', $default);
        $this->assertMatchesRegularExpression('~data-offer-survey-form[^>]*hidden~', $default);

        $rated = PromoOffersSurvey::drawPromoOffersSurvey(title: 'Как?', state: PromoOffersSurveyState::Rated);
        $this->assertSame(4, substr_count($rated, 'offer-survey__star_on'));
        $this->assertStringContainsString('aria-checked="true"', $rated);

        $error = PromoOffersSurvey::drawPromoOffersSurvey(title: 'Как?', state: PromoOffersSurveyState::Error, rating: 2, error: 'Сбой');
        $this->assertSame(2, substr_count($error, 'offer-survey__star_on'));
        $this->assertStringContainsString('Сбой', $error);

        $sent = PromoOffersSurvey::drawPromoOffersSurvey(title: 'Как?', state: PromoOffersSurveyState::Sent);
        $this->assertStringContainsString('Спасибо!', $sent);
        $this->assertMatchesRegularExpression('~data-offer-survey-view[^>]*hidden~', $sent);
    }

    public function testExit(): void
    {
        $this->assertSame('', PromoOffersExit::drawPromoOffersExit());

        $html = PromoOffersExit::drawPromoOffersExit(title: 'Постойте', coupon: ['code' => 'A<1', 'title' => 'T'], modalId: 'exit', delay: 3);
        $this->assertStringContainsString('data-offer-exit-modal="exit"', $html);
        $this->assertStringContainsString('data-offer-exit-delay="3"', $html);
        $this->assertStringContainsString('data-offer-coupon-copy="A&lt;1"', $html);
        $this->assertStringContainsString('data-offer-exit-decline', $html);

        $plain = PromoOffersExit::drawPromoOffersExit(title: 'Постойте');
        $this->assertStringNotContainsString('data-offer-exit-modal', $plain);
        $this->assertStringNotContainsString('offer-coupon', $plain);
    }

    public function testReferral(): void
    {
        $this->assertSame('', PromoOffersReferral::drawPromoOffersReferral(title: 'T'));
        $this->assertSame('', PromoOffersReferral::drawPromoOffersReferral(link: 'x'));

        $html = PromoOffersReferral::drawPromoOffersReferral(
            title: 'T',
            link: 'simflex.shop/r/a',
            stats: [['value' => 3, 'label' => 'друзей'], ['value' => 5, 'label' => 'б'], ['value' => 9, 'label' => 'лишняя']],
        );
        $this->assertStringContainsString('data-link="https://simflex.shop/r/a"', $html);
        $this->assertStringContainsString('mailto:?body=', $html);
        $this->assertSame(2, substr_count($html, 'class="offer-referral__stat"'));
        $this->assertStringContainsString('data-offer-referral-close', $html);
        $this->assertStringNotContainsString('data-offer-referral-close', PromoOffersReferral::drawPromoOffersReferral(title: 'T', link: 'x', closable: false));

        $copied = PromoOffersReferral::drawPromoOffersReferral(title: 'T', link: 'x', state: PromoOffersReferralState::Copied);
        $this->assertStringContainsString('offer-referral-state_copied', $copied);
        $this->assertStringContainsString('>Скопировано<', $copied);
    }
}
