<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageBundle\Layout as Bundle;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageLink\Layout as Link;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPagePanel\Layout as Panel;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageSeller\Layout as Seller;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageShare\Layout as Share;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageStores\Layout as Stores;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageTrust\Layout as Trust;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5e плана дизайн-системы (Figma Catalog/Product page): панель действий, ссылка на товар,
 * «Поделиться», продавец, гарантии, магазины и набор
 */
class ProductPageExtraComponentsTest extends Unit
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

    public function testPanelPartsAreOptional(): void
    {
        $empty = Panel::drawProductPagePanel();
        $this->assertStringNotContainsString('data-sf-product-action', $empty);
        $this->assertStringNotContainsString('data-sf-share', $empty);

        $html = Panel::drawProductPagePanel(7, '4.5', 10, questions: 3, inCompare: true, shareUrl: 'https://e.com/p');
        $this->assertMatchesRegularExpression('/data-sf-product-action="compare"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/data-sf-product-action="favorite"[^>]*aria-pressed="false"/', $html);
        $this->assertStringContainsString('3 вопр.', $html);
        preg_match('/data-sf-share="([^"]+)"/', $html, $match);
        $this->assertStringContainsString('id="' . $match[1] . '"', $html);
    }

    public function testShareEncodesAddress(): void
    {
        $html = Share::drawProductPageShare('share', 'https://e.com/p?a=1&b=2', '"Товар"');
        $this->assertStringContainsString('t.me/share/url?url=https%3A%2F%2Fe.com%2Fp%3Fa%3D1%26b%3D2', $html);
        $this->assertStringContainsString('data-title="&quot;Товар&quot;"', $html);
        $this->assertStringContainsString(' hidden>', $html);
    }

    public function testTextsAreEscaped(): void
    {
        $this->assertStringContainsString('&lt;i&gt;', Link::drawProductPageLink('<i>', '#'));
        $this->assertStringContainsString('&lt;i&gt;', Seller::drawProductPageSeller('<i>'));
        $this->assertStringContainsString(
            '&lt;i&gt;',
            Trust::drawProductPageTrust([['icon' => 'award', 'title' => '<i>']]),
        );
    }

    public function testStoresCount(): void
    {
        $this->assertSame('1 магазин', Stores::storesCount(1));
        $this->assertSame('3 магазина', Stores::storesCount(3));
        $this->assertSame('12 магазинов', Stores::storesCount(12));
        $this->assertSame('21 магазин', Stores::storesCount(21));
    }

    public function testBundleSumsCheckedItems(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Товар', 'price' => 100.0, 'checked' => false],
            ['id' => 2, 'name' => 'Чехол', 'price' => 20.0],
            ['id' => 3, 'name' => 'Зарядка', 'price' => 5.0, 'checked' => false],
            ['id' => 4, 'name' => 'Лишний', 'price' => 1.0],
        ];
        $html = Bundle::drawProductPageBundle($items);
        $this->assertStringContainsString("data-sf-bundle-total aria-live=\"polite\">120\u{A0}₽", $html);
        $this->assertStringNotContainsString('Лишний', $html);
    }
}
