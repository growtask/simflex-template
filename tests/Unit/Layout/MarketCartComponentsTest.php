<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;
use Simflex\Ecom\Layout\Components\Market\Cart\CartAddon\CartAddonState;
use Simflex\Ecom\Layout\Components\Market\Cart\CartAddon\Layout as Addon;
use Simflex\Ecom\Layout\Components\Market\Cart\CartBundle\Layout as Bundle;
use Simflex\Ecom\Layout\Components\Market\Cart\CartItem\CartItemState;
use Simflex\Ecom\Layout\Components\Market\Cart\CartItem\Layout as Item;
use Simflex\Ecom\Layout\Components\Market\Cart\CartList\CartListType;
use Simflex\Ecom\Layout\Components\Market\Cart\CartList\Layout as ItemList;
use Simflex\Ecom\Layout\Components\Market\Cart\CartPanel\CartPanelType;
use Simflex\Ecom\Layout\Components\Market\Cart\CartPanel\Layout as Panel;
use Simflex\Ecom\Layout\Components\Market\Cart\CartSort\CartSortType;
use Simflex\Ecom\Layout\Components\Market\Cart\CartSort\Layout as Sort;

/**
 * Компоненты магазина, часть 6b плана дизайн-системы (Figma Market/Cart): строки корзины, пары, группы, сортировка
 */
class MarketCartComponentsTest extends Unit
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

    public function testItemStates(): void
    {
        $html = Item::drawCartItem(7, '<Товар>', 100, 150, quantity: 2, selectable: true);
        $this->assertStringContainsString('data-sf-cart-item="7"', $html);
        $this->assertStringContainsString('&lt;Товар&gt;', $html);
        $this->assertStringContainsString('name="quantity"', $html);
        $this->assertStringContainsString('data-sf-cart-select', $html);
        $this->assertStringContainsString('за шт.', $html);

        $history = Item::drawCartItem(7, 'Товар', 100, quantity: 3, state: CartItemState::History);
        $this->assertStringNotContainsString('name="quantity"', $history);
        $this->assertStringContainsString('3 шт.', $history);

        $this->assertStringContainsString('aria-busy="true"', Item::drawCartItem(0, '', 0, state: CartItemState::Loading));
    }

    public function testListBundleAndAddon(): void
    {
        $list = ItemList::drawCartList(['<i>row</i>'], [['title' => 'Недоступно', 'rows' => ['a', 'b']]]);
        $this->assertStringContainsString('<i>row</i>', $list);
        $this->assertStringContainsString('aria-expanded="false"', $list);
        $this->assertStringContainsString('data-sf-cart-retry', ItemList::drawCartList(type: CartListType::Error));

        $this->assertStringContainsString('не действует', Bundle::drawCartBundle(['a', 'b'], broken: true));
        $addon = Addon::drawCartAddon(4, 'Гарантия', price: 120, state: CartAddonState::Added);
        $this->assertStringContainsString('aria-pressed="true"', $addon);
    }

    public function testPanelAndSort(): void
    {
        $this->assertStringContainsString('Удалить выбранное', Panel::drawCartPanel(CartPanelType::Checked));
        $modal = Sort::drawCartSort('cheap', CartSortType::Modal, 'sort-test');
        $this->assertStringContainsString('data-modal="sort-test"', $modal);
        $this->assertStringContainsString('data-sf-cart-sort="cheap" aria-current="true"', $modal);
    }
}
