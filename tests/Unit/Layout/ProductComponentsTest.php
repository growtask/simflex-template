<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\Badge\BadgeProduct\BadgeProductStyle;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductCart\Layout as ProductCart;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductCart\ProductCartSize;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductCart\ProductCartState;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductCartSimple\Layout as ProductCartSimple;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductCompare\Layout as ProductCompare;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductFavorite\Layout as ProductFavorite;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductLine\Layout as ProductLine;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductMain\Layout as ProductMain;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductMain\ProductMainType;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductNotify\Layout as ProductNotify;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductNotify\ProductNotifyState;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductNotify\ProductNotifyType;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductPromo\Layout as ProductPromo;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductRemove\Layout as ProductRemove;
use Simflex\Catalog\Layout\Components\Catalog\Product\ProductTier\Layout as ProductTier;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5b плана дизайн-системы (Figma Catalog/Product): кнопки избранного, сравнения и удаления,
 * корзина, оптовые цены, подписка, промо, карточка и строка товара
 */
class ProductComponentsTest extends Unit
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

    public function testActionButtonsStateAndAccessibility(): void
    {
        $fav = ProductFavorite::drawProductFavorite(7, true, 3);
        $this->assertStringContainsString('aria-pressed="true"', $fav);
        $this->assertStringContainsString('product-action_active', $fav);
        $this->assertStringContainsString('data-id="7"', $fav);
        $this->assertStringContainsString('aria-label="Избранное"', $fav);
        $this->assertStringContainsString('product-action__count', $fav);
        $this->assertStringContainsString('role="tooltip"', $fav, 'подсказка справа');

        $off = ProductFavorite::drawProductFavorite(7, tooltip: false);
        $this->assertStringContainsString('aria-pressed="false"', $off);
        $this->assertStringNotContainsString('role="tooltip"', $off);
        $this->assertStringNotContainsString('product-action__count', $off);

        $compare = ProductCompare::drawProductCompare(7, disabled: true);
        $this->assertStringContainsString('data-sf-product-action="compare"', $compare);
        $this->assertStringContainsString('disabled', $compare);

        $remove = ProductRemove::drawProductRemove(7);
        $this->assertStringNotContainsString('aria-pressed', $remove, 'у «Удалить» нет состояния');
        $this->assertStringContainsString('aria-label="Удалить"', $remove);
    }

    public function testCartStates(): void
    {
        $static = ProductCart::drawProductCart(5, price: 7990, oldPrice: '15 990 ₽');
        $this->assertStringContainsString('data-sf-product-cart-add="5"', $static);
        $this->assertStringContainsString("7\u{A0}990\u{A0}₽", $static, 'цена — в тексте кнопки');
        $this->assertStringContainsString('product-cart__old', $static);
        $this->assertMatchesRegularExpression('/product-cart__add"(?![^>]*hidden)/', $static);
        $this->assertMatchesRegularExpression('/product-cart__count"[^>]*hidden/', $static, 'количество скрыто до нажатия');

        $changed = ProductCart::drawProductCart(5, ProductCartState::Changed, quantity: 3, stock: 20, price: 7990);
        $this->assertMatchesRegularExpression('/product-cart__add"[^>]*hidden/', $changed);
        $this->assertStringContainsString('data-sf-product-cart-qty>3<', $changed);
        $this->assertStringContainsString('product-cart__times', $changed, 'плашка «количество × цена»');
        $this->assertDoesNotMatchRegularExpression('/data-sf-product-cart-step="1"[^>]*disabled/', $changed);

        $max = ProductCart::drawProductCart(5, ProductCartState::Max, quantity: 12);
        $this->assertMatchesRegularExpression('/data-sf-product-cart-step="1"[^>]*disabled/', $max, 'предел — остаток');
        $this->assertStringContainsString('data-stock="12"', $max);

        $this->assertStringContainsString('Оставить заявку', ProductCart::drawProductCart(5, ProductCartState::NoStock));
        $preorder = ProductCart::drawProductCart(5, ProductCartState::Preorder, note: 'Через 2 недели');
        $this->assertStringContainsString('Предзаказ', $preorder);
        $this->assertStringContainsString('product-cart__note', $preorder);
        $this->assertStringContainsString('product-cart_size_xs', ProductCart::drawProductCart(5, size: ProductCartSize::ExtraSmall));

        $simple = ProductCartSimple::drawProductCartSimple(5, true, 4);
        $this->assertStringContainsString('product-cart-simple', $simple);
        $this->assertStringContainsString('data-sf-product-cart-qty>4<', $simple);
    }

    public function testTierMarksCurrentLevel(): void
    {
        $levels = [
            ['title' => 'Уровень 1', 'price' => '7 990 ₽', 'old' => '16 990 ₽', 'hint' => 'От 1 шт.'],
            ['title' => 'Уровень 2', 'price' => '6 990 ₽'],
        ];
        $html = ProductTier::drawProductTier($levels, 1);
        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
        $this->assertStringContainsString('<s class="product-tier__old">16 990 ₽</s>', $html);
        $this->assertSame(1, substr_count($html, 'role="tooltip"'), 'подсказка только у первого уровня');
    }

    public function testNotifyStatesAndTypes(): void
    {
        $default = ProductNotify::drawProductNotify(3);
        $this->assertStringContainsString('Сообщить о поступлении', $default);
        $this->assertStringContainsString('data-type="stock"', $default);
        $this->assertMatchesRegularExpression('/product-notify__success"[^>]*hidden/', $default);

        $success = ProductNotify::drawProductNotify(3, ProductNotifyType::Price, ProductNotifyState::Success);
        $this->assertStringContainsString('Напишем, когда цена снизится', $success);
        $this->assertMatchesRegularExpression('/product-notify__form"[^>]*hidden/', $success);

        $filled = ProductNotify::drawProductNotify(3, state: ProductNotifyState::Filled, mobile: true);
        $this->assertStringContainsString('name@example.com', $filled);
        $this->assertStringContainsString('product-notify_view_mobile', $filled);
    }

    public function testPromoIsLink(): void
    {
        $html = ProductPromo::drawProductPromo('Скидки', 'Текст', '/sale', mobile: true);
        $this->assertStringContainsString('href="/sale"', $html);
        $this->assertStringContainsString('product-promo_view_mobile', $html);
        $this->assertStringContainsString('Акция', $html);
        $this->assertStringNotContainsString('Акция', ProductPromo::drawProductPromo('Скидки', badge: ''));
    }

    public function testMainCardPartsFollowData(): void
    {
        $product = [
            'id' => 9,
            'title' => 'Дрель <b>',
            'link' => '/p/9',
            'images' => ['/a.jpg', '/b.jpg', '/c.jpg'],
            'badges' => [['text' => '−20 %', 'style' => BadgeProductStyle::Sale]],
            'rating' => '4.5',
            'reviews' => '12',
            'variants' => ['S', 'M'],
            'tiers' => [['title' => 'Уровень 1', 'price' => '1 ₽']],
            'price' => '7 990 ₽',
            'bonus' => '+10',
            'delivery' => 'Завтра',
        ];
        $card = ProductMain::drawProductMain($product);
        $this->assertStringContainsString('Дрель &lt;b&gt;', $card, 'название экранируется');
        $this->assertSame(3, substr_count($card, 'data-sf-product-slide'));
        $this->assertSame(3, substr_count($card, 'data-sf-product-dot'));
        $this->assertStringContainsString('product-main__rating', $card);
        $this->assertStringContainsString('product-main__variant', $card);
        $this->assertStringContainsString('product-tier', $card);
        $this->assertStringContainsString('Бонусы:', $card);
        $this->assertStringContainsString('В наличии', $card);
        $this->assertStringContainsString('data-sf-product-cart-add="9"', $card);
        $this->assertStringContainsString('data-sf-product-step="-1"', $card, 'стрелки есть при нескольких фото');

        $slider = ProductMain::drawProductMain($product, ProductMainType::Slider);
        $this->assertStringNotContainsString('data-sf-product-step', ProductMain::drawProductMain(['id' => 1, 'images' => ['/a.jpg']]), 'одно фото — без стрелок');
        $this->assertStringContainsString('data-sf-product-step="1"', $slider);

        $none = ProductMain::drawProductMain(['id' => 1, 'title' => 'Товар', 'inStock' => false, 'details' => false]);
        $this->assertStringContainsString('product-main_unavailable', $none);
        $this->assertStringContainsString('Нет в наличии', $none);
        $this->assertStringContainsString('Оставить заявку', $none);
        $this->assertStringNotContainsString('product-main__rating', $none);
        $this->assertStringNotContainsString('product-main__variant', $none);
    }

    public function testLineSharesCardData(): void
    {
        $line = ProductLine::drawProductLine(['id' => 4, 'title' => 'Товар', 'price' => '100 ₽', 'tiers' => [['title' => 'У1', 'price' => '1']]]);
        $this->assertStringContainsString('product-line', $line);
        $this->assertStringContainsString('data-sf-product-cart-add="4"', $line);
        $this->assertStringContainsString('product-tier', $line);

        $off = ProductLine::drawProductLine(['id' => 4, 'title' => 'Товар', 'inStock' => false]);
        $this->assertStringContainsString('Сообщить о поступлении', $off, 'нет в наличии — подписка вместо корзины');
    }
}
