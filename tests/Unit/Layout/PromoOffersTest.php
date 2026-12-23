<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersApp\Layout as PromoOffersApp;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersApp\PromoOffersAppStyle;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersCoupon\Layout as PromoOffersCoupon;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersCoupon\PromoOffersCouponState;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersFloat\Layout as PromoOffersFloat;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersPush\Layout as PromoOffersPush;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersPush\PromoOffersPushState;
use Simflex\Core\Layout\Components\Promo\PromoOffers\PromoOffersViewing\Layout as PromoOffersViewing;
use Simflex\Core\System\Container;

/**
 * Отрисовка Promo/Offers (coupon, viewing, float, push, app)
 */
class PromoOffersTest extends Unit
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

    public function testCouponStates(): void
    {
        $this->assertSame('', PromoOffersCoupon::drawPromoOffersCoupon(code: ' '));

        $default = PromoOffersCoupon::drawPromoOffersCoupon(code: 'A<B', title: 'T');
        $this->assertStringContainsString('offer-coupon-state_default', $default);
        $this->assertStringContainsString('data-offer-coupon-copy="A&lt;B"', $default);
        $this->assertStringContainsString('aria-label="Скопировать код A&lt;B"', $default);

        $copied = PromoOffersCoupon::drawPromoOffersCoupon(code: 'X1', state: PromoOffersCouponState::Copied);
        $this->assertStringContainsString('>Скопировано<', $copied);

        $expired = PromoOffersCoupon::drawPromoOffersCoupon(code: 'X1', state: PromoOffersCouponState::Expired);
        $this->assertStringContainsString('offer-coupon-state_expired', $expired);
        $this->assertStringNotContainsString('data-offer-coupon-copy', $expired);
    }

    public function testViewingThresholdAndAgreement(): void
    {
        $this->assertSame('', PromoOffersViewing::drawPromoOffersViewing(count: 1));
        $this->assertSame('', PromoOffersViewing::drawPromoOffersViewing(count: 3, min: 5));
        $this->assertStringContainsString('Сейчас смотрят 12 человек', PromoOffersViewing::drawPromoOffersViewing(count: 12));
        $this->assertStringContainsString('Сейчас смотрит 21 человек', PromoOffersViewing::drawPromoOffersViewing(count: 21));
        $this->assertStringContainsString('Сейчас смотрят 11 человек', PromoOffersViewing::drawPromoOffersViewing(count: 11));
        $this->assertStringContainsString('Смотрят: 1 200', PromoOffersViewing::drawPromoOffersViewing(count: 1200, text: 'Смотрят: {count}'));
    }

    public function testFloatButtons(): void
    {
        $this->assertSame('', PromoOffersFloat::drawPromoOffersFloat(chat: false, call: false, top: false));
        // Звонок без адреса не выводится
        $this->assertSame('', PromoOffersFloat::drawPromoOffersFloat(chat: false, top: false));

        $all = PromoOffersFloat::drawPromoOffersFloat(chatLink: '/chat', callLink: 'tel:+7800');
        $this->assertStringContainsString('href="/chat"', $all);
        $this->assertStringContainsString('href="tel:+7800"', $all);
        $this->assertStringContainsString('data-offer-float-top', $all);
        $this->assertStringContainsString('hidden', $all);

        $button = PromoOffersFloat::drawPromoOffersFloat(call: false, top: false, chatAttributes: ['data-chat-open' => '']);
        $this->assertStringContainsString('<button', $button);
        $this->assertStringContainsString('data-chat-open', $button);
        $this->assertStringNotContainsString('offer-float__button_top', $button);

        $inline = PromoOffersFloat::drawPromoOffersFloat(inline: true);
        $this->assertStringContainsString('offer-float_inline', $inline);
    }

    public function testPushStates(): void
    {
        $default = PromoOffersPush::drawPromoOffersPush();
        $this->assertStringContainsString('offer-push-state_default', $default);
        $this->assertStringContainsString('Разрешить', $default);
        $this->assertStringContainsString('data-offer-push-allow', $default);
        $this->assertSame(3, substr_count($default, '<template data-offer-push-state='));

        $blocked = PromoOffersPush::drawPromoOffersPush(state: PromoOffersPushState::Blocked, helpLink: '/help', auto: false);
        $this->assertStringContainsString('Уведомления заблокированы', $blocked);
        $this->assertStringContainsString('href="/help"', $blocked);
        $this->assertStringNotContainsString('<template', $blocked);
        $this->assertStringNotContainsString('data-offer-push-auto', $blocked);

        $texts = PromoOffersPush::drawPromoOffersPush(state: PromoOffersPushState::Allowed, texts: ['allowed' => ['title' => 'Готово <b>']], auto: false);
        $this->assertStringContainsString('Готово &lt;b&gt;', $texts);
        $this->assertStringContainsString('Типы можно поменять в настройках.', $texts);
    }

    public function testAppStyles(): void
    {
        $this->assertSame('', PromoOffersApp::drawPromoOffersApp(title: ''));

        $bar = PromoOffersApp::drawPromoOffersApp(title: 'Simflex', sub: 'Бесплатно', installLink: '/store');
        $this->assertStringContainsString('offer-app-style_bar', $bar);
        $this->assertStringContainsString('href="/store"', $bar);
        $this->assertStringContainsString('data-remember', $bar);
        $this->assertStringNotContainsString('offer-app__qr', $bar);

        $card = PromoOffersApp::drawPromoOffersApp(title: 'Simflex', style: PromoOffersAppStyle::Card, remember: false);
        $this->assertStringContainsString('offer-app-style_card', $card);
        $this->assertStringContainsString('offer-app__qr-text', $card);
        $this->assertStringNotContainsString('data-remember', $card);
    }
}
