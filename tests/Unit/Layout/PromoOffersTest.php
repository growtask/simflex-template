<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\Offers\OfferApp\Layout as OfferApp;
use Simflex\Core\Layout\Components\Promo\Offers\OfferApp\OfferAppStyle;
use Simflex\Core\Layout\Components\Promo\Offers\OfferCoupon\Layout as OfferCoupon;
use Simflex\Core\Layout\Components\Promo\Offers\OfferCoupon\OfferCouponState;
use Simflex\Core\Layout\Components\Promo\Offers\OfferFloat\Layout as OfferFloat;
use Simflex\Core\Layout\Components\Promo\Offers\OfferPush\Layout as OfferPush;
use Simflex\Core\Layout\Components\Promo\Offers\OfferPush\OfferPushState;
use Simflex\Core\Layout\Components\Promo\Offers\OfferViewing\Layout as OfferViewing;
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
        $this->assertSame('', OfferCoupon::drawOfferCoupon(code: ' '));

        $default = OfferCoupon::drawOfferCoupon(code: 'A<B', title: 'T');
        $this->assertStringContainsString('offer-coupon-state_default', $default);
        $this->assertStringContainsString('data-offer-coupon-copy="A&lt;B"', $default);
        $this->assertStringContainsString('aria-label="Скопировать код A&lt;B"', $default);

        $copied = OfferCoupon::drawOfferCoupon(code: 'X1', state: OfferCouponState::Copied);
        $this->assertStringContainsString('>Скопировано<', $copied);

        $expired = OfferCoupon::drawOfferCoupon(code: 'X1', state: OfferCouponState::Expired);
        $this->assertStringContainsString('offer-coupon-state_expired', $expired);
        $this->assertStringNotContainsString('data-offer-coupon-copy', $expired);
    }

    public function testViewingThresholdAndAgreement(): void
    {
        $this->assertSame('', OfferViewing::drawOfferViewing(count: 1));
        $this->assertSame('', OfferViewing::drawOfferViewing(count: 3, min: 5));
        $this->assertStringContainsString('Сейчас смотрят 12 человек', OfferViewing::drawOfferViewing(count: 12));
        $this->assertStringContainsString('Сейчас смотрит 21 человек', OfferViewing::drawOfferViewing(count: 21));
        $this->assertStringContainsString('Сейчас смотрят 11 человек', OfferViewing::drawOfferViewing(count: 11));
        $this->assertStringContainsString('Смотрят: 1 200', OfferViewing::drawOfferViewing(count: 1200, text: 'Смотрят: {count}'));
    }

    public function testFloatButtons(): void
    {
        $this->assertSame('', OfferFloat::drawOfferFloat(chat: false, call: false, top: false));
        // Звонок без адреса не выводится
        $this->assertSame('', OfferFloat::drawOfferFloat(chat: false, top: false));

        $all = OfferFloat::drawOfferFloat(chatLink: '/chat', callLink: 'tel:+7800');
        $this->assertStringContainsString('href="/chat"', $all);
        $this->assertStringContainsString('href="tel:+7800"', $all);
        $this->assertStringContainsString('data-offer-float-top', $all);
        $this->assertStringContainsString('hidden', $all);

        $button = OfferFloat::drawOfferFloat(call: false, top: false, chatAttributes: ['data-chat-open' => '']);
        $this->assertStringContainsString('<button', $button);
        $this->assertStringContainsString('data-chat-open', $button);
        $this->assertStringNotContainsString('offer-float__button_top', $button);

        $inline = OfferFloat::drawOfferFloat(inline: true);
        $this->assertStringContainsString('offer-float_inline', $inline);
    }

    public function testPushStates(): void
    {
        $default = OfferPush::drawOfferPush();
        $this->assertStringContainsString('offer-push-state_default', $default);
        $this->assertStringContainsString('Разрешить', $default);
        $this->assertStringContainsString('data-offer-push-allow', $default);
        $this->assertSame(3, substr_count($default, '<template data-offer-push-state='));

        $blocked = OfferPush::drawOfferPush(state: OfferPushState::Blocked, helpLink: '/help', auto: false);
        $this->assertStringContainsString('Уведомления заблокированы', $blocked);
        $this->assertStringContainsString('href="/help"', $blocked);
        $this->assertStringNotContainsString('<template', $blocked);
        $this->assertStringNotContainsString('data-offer-push-auto', $blocked);

        $texts = OfferPush::drawOfferPush(state: OfferPushState::Allowed, texts: ['allowed' => ['title' => 'Готово <b>']], auto: false);
        $this->assertStringContainsString('Готово &lt;b&gt;', $texts);
        $this->assertStringContainsString('Типы можно поменять в настройках.', $texts);
    }

    public function testAppStyles(): void
    {
        $this->assertSame('', OfferApp::drawOfferApp(title: ''));

        $bar = OfferApp::drawOfferApp(title: 'Simflex', sub: 'Бесплатно', installLink: '/store');
        $this->assertStringContainsString('offer-app-style_bar', $bar);
        $this->assertStringContainsString('href="/store"', $bar);
        $this->assertStringContainsString('data-remember', $bar);
        $this->assertStringNotContainsString('offer-app__qr', $bar);

        $card = OfferApp::drawOfferApp(title: 'Simflex', style: OfferAppStyle::Card, remember: false);
        $this->assertStringContainsString('offer-app-style_card', $card);
        $this->assertStringContainsString('offer-app__qr-text', $card);
        $this->assertStringNotContainsString('data-remember', $card);
    }
}
