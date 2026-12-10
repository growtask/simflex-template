<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageAbout\Layout as About;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageAbout\ProductPageAboutType;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageDelivery\Layout as Delivery;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageDelivery\ProductPageDeliveryState;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageInfo\Layout as Info;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageInfo\ProductPageInfoStyle;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5e плана дизайн-системы (Figma Catalog/Product page): информация о товаре, анонс и доставка
 */
class ProductPageInfoComponentsTest extends Unit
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

    public function testInfoTabsAndWindows(): void
    {
        $tabs = ['about' => ['title' => '<Обзор>', 'content' => '<p>Текст</p>'], 'docs' => ['title' => 'Документы']];

        $block = Info::drawProductPageInfo('info', $tabs, 'docs');
        $this->assertStringContainsString('&lt;Обзор&gt;', $block);
        $this->assertMatchesRegularExpression('/id="info-about"[^>]*hidden/', $block);
        $this->assertDoesNotMatchRegularExpression('/id="info-docs"[^>]*hidden/', $block);
        $this->assertStringContainsString('product-info__empty', $block);

        $windows = Info::drawProductPageInfo('info', $tabs, style: ProductPageInfoStyle::Modal);
        $this->assertStringNotContainsString('role="tablist"', $windows);
        $this->assertStringContainsString('id="info-about"', $windows);
    }

    public function testAboutOpensTabOrWindow(): void
    {
        $tab = About::drawProductPageAbout(text: '<b>', infoId: 'info');
        $this->assertStringContainsString('data-sf-info-open="about"', $tab);
        $this->assertStringContainsString('&lt;b&gt;', $tab);

        $rows = [['name' => 'Вес', 'value' => '1 кг']];
        $window = About::drawProductPageAbout(ProductPageAboutType::Specs, rows: $rows, infoId: 'info', modal: true);
        $this->assertStringContainsString('data-modal="info-specs"', $window);
        $this->assertStringContainsString('1 кг', $window);
    }

    public function testDeliveryStates(): void
    {
        $options = [['title' => 'Курьер', 'price' => 'Бесплатно']];
        $html = Delivery::drawProductPageDelivery('Москву', $options, cityModal: 'city');
        $this->assertStringContainsString('data-modal="city"', $html);
        $this->assertStringContainsString('Курьер', $html);

        $empty = Delivery::drawProductPageDelivery('Москву', $options, state: ProductPageDeliveryState::Empty);
        $this->assertStringContainsString('Сюда доставки нет', $empty);
        $this->assertStringNotContainsString('Курьер', $empty);
        $this->assertStringContainsString('data-sf-city-change', $empty);
    }
}
