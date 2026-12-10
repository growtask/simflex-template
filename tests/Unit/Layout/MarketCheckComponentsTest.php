<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;
use Simflex\Ecom\Layout\Components\Market\Cart\CartBar\CartBarState;
use Simflex\Ecom\Layout\Components\Market\Cart\CartBar\Layout as Bar;
use Simflex\Ecom\Layout\Components\Market\Cart\CartCheck\CartCheckState;
use Simflex\Ecom\Layout\Components\Market\Cart\CartCheck\Layout as Check;
use Simflex\Ecom\Layout\Components\Market\Cart\CartConfirm\CartConfirmType;
use Simflex\Ecom\Layout\Components\Market\Cart\CartConfirm\Layout as Confirm;
use Simflex\Ecom\Layout\Components\Market\Cart\CartEmpty\Layout as EmptyCart;
use Simflex\Ecom\Layout\Components\Market\Cart\CartPromocode\CartPromocodeState;
use Simflex\Ecom\Layout\Components\Market\Cart\CartPromocode\Layout as Promocode;
use Simflex\Ecom\Layout\Components\Market\Cart\CartSidebar\CartSidebarType;
use Simflex\Ecom\Layout\Components\Market\Cart\CartSidebar\Layout as Sidebar;

/**
 * Компоненты магазина, часть 6c плана дизайн-системы (Figma Market/Cart): чек, промокод, шторка, подтверждение
 */
class MarketCheckComponentsTest extends Unit
{
    private mixed $configBackup;

    protected function _before(): void
    {
        $this->configBackup = Container::isSet('config') ? Container::get('config') : null;
        Container::set('config', (object)['theme' => 'default', 'devMode' => true]);
        Container::set('location', Location::Site);
    }

    protected function _after(): void
    {
        Container::set('config', $this->configBackup);
    }

    public function testCheckRowsAndButton(): void
    {
        $html = Check::drawCartCheck(count: 2, sum: 100, total: 90, delivery: 0, discount: 10);
        $this->assertStringContainsString('бесплатно', $html);
        $this->assertStringContainsString('Скидка:', $html);
        $this->assertStringNotContainsString('data-sf-cart-bonuses', $html);
        $this->assertStringNotContainsString('data-sf-cart-locked', $html);

        $this->assertStringContainsString('data-sf-cart-locked', Check::drawCartCheck(count: 1, minimum: 400));
        $this->assertStringContainsString('data-sf-cart-agreement', Check::drawCartCheck(count: 1, agreement: true));
        $this->assertStringContainsString('aria-busy="true"', Check::drawCartCheck(state: CartCheckState::Loading));
    }

    public function testPromocodeBarAndEmpty(): void
    {
        $this->assertStringContainsString('Такого промокода нет', Promocode::drawCartPromocode(
            'X',
            CartPromocodeState::Error
        ));
        $this->assertStringContainsString('readonly', Promocode::drawCartPromocode('X', CartPromocodeState::Applied));
        $this->assertStringContainsString('disabled', Bar::drawCartBar(0, state: CartBarState::None));

        $empty = EmptyCart::drawCartEmpty([['title' => '<Дом>', 'link' => '/h']], loginLink: '');
        $this->assertStringContainsString('&lt;Дом&gt;', $empty);
        $this->assertStringNotContainsString('Войти<', $empty);
    }

    public function testWindows(): void
    {
        $confirm = Confirm::drawCartConfirm('c', CartConfirmType::Clear);
        $this->assertStringContainsString('role="alertdialog"', $confirm);
        $this->assertStringContainsString('data-sf-cart-confirm="clear"', $confirm);

        $sidebar = Sidebar::drawCartSidebar('s', type: CartSidebarType::Empty);
        $this->assertStringContainsString('cart-sidebar', $sidebar);
        $this->assertStringContainsString('Пока здесь пусто', $sidebar);
    }
}
