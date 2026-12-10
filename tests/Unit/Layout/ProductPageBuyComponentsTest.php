<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageBuy\Layout as Buy;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageBuy\ProductPageBuyState;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageBuy\ProductPageBuyStyle;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageChoice\Layout as Choice;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageChoice\ProductPageChoiceState;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageChoice\ProductPageChoiceStyle;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5e плана дизайн-системы (Figma Catalog/Product page): блок покупки и опции товара
 */
class ProductPageBuyComponentsTest extends Unit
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

    public function testBuyStates(): void
    {
        $html = Buy::drawProductPageBuy(7990, 16990, 5, freeShippingFrom: 8110, saleEnds: time() + 3600);
        $this->assertStringContainsString('В корзину', $html);
        $this->assertStringContainsString('data-sf-buy-now="5"', $html);
        $this->assertStringContainsString('data-sf-buy-timer', $html);
        $this->assertStringContainsString("120\u{A0}₽", $html);

        $none = Buy::drawProductPageBuy(7990, id: 5, state: ProductPageBuyState::NoStock);
        $this->assertStringContainsString('data-sf-product-cart-notify="5"', $none);
        $this->assertStringNotContainsString('data-sf-buy-now', $none);

        $gone = Buy::drawProductPageBuy(7990, 16990, 5, ProductPageBuyState::Discontinued, similarLink: '/similar');
        $this->assertStringContainsString('href="/similar"', $gone);
        $this->assertStringNotContainsString('data-sf-product-cart-add', $gone);
        $this->assertStringNotContainsString('product-buy__old', $gone);
    }

    public function testStickyAndDuration(): void
    {
        $html = Buy::drawProductPageBuy(7990, 16990, 5, style: ProductPageBuyStyle::Sticky, bonus: '+9');
        $this->assertStringContainsString('product-buy_style_sticky', $html);
        $this->assertStringNotContainsString('product-buy__bonus', $html);
        $this->assertSame('2 д 04:12', Buy::duration(2 * 86400 + 4 * 3600 + 12 * 60));
        $this->assertSame('00:05', Buy::duration(300));
    }

    public function testChoiceShowsSelectedValue(): void
    {
        $options = [['value' => 's', 'label' => '<S>'], ['value' => 'm', 'label' => 'M', 'disabled' => true]];
        $html = Choice::drawProductPageChoice('size', 'Размер', $options, 's');
        $this->assertStringContainsString('data-sf-product-choice-value>&lt;S&gt;<', $html);
        $this->assertMatchesRegularExpression('/value="m"[^>]*disabled/', $html);

        $color = Choice::drawProductPageChoice('color', 'Цвет', $options, 's', ProductPageChoiceStyle::Color);
        $this->assertSame(2, substr_count($color, 'class="product-color__input"'));
    }

    public function testChoiceLoading(): void
    {
        $html = Choice::drawProductPageChoice('size', 'Размер', state: ProductPageChoiceState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertSame(5, substr_count($html, 'product-choice__skeleton'));
    }
}
