<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageGallery\Layout as Gallery;
use Simflex\Catalog\Layout\Components\Catalog\ProductPage\ProductPageLightbox\Layout as Lightbox;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5e плана дизайн-системы (Figma Catalog/Product page): галерея товара и просмотр фото
 */
class ProductPageGalleryComponentsTest extends Unit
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

    public function testGalleryThumbsVideoAndLightbox(): void
    {
        $items = [['src' => '/a.png'], ['src' => '/b.png', 'video' => '/v.mp4']];
        $html = Gallery::drawProductPageGallery($items, 'g', '<Дрель>');

        $this->assertSame(2, substr_count($html, 'data-sf-gallery-slide'));
        $this->assertStringContainsString('data-sf-gallery-play="/v.mp4"', $html);
        $this->assertStringContainsString('data-modal="g-lightbox"', $html);
        $this->assertStringContainsString('id="g-lightbox"', $html);
        $this->assertStringContainsString('&lt;Дрель&gt;', $html);
        $this->assertStringNotContainsString('<Дрель>', $html);
        $this->assertMatchesRegularExpression('/product-gallery__jump" data-sf-gallery-go="1"/', $html, 'метка видео');
    }

    public function testSinglePhotoHasNoNavigation(): void
    {
        $html = Gallery::drawProductPageGallery([['src' => '/a.png']], zoom: false);

        $this->assertStringNotContainsString('data-sf-gallery-go', $html);
        $this->assertStringNotContainsString('data-sf-gallery-counter', $html);
        $this->assertStringNotContainsString('data-modal', $html);
    }

    public function testPrepareFillsDefaults(): void
    {
        $this->assertCount(1, Gallery::prepare([]));
        $item = Gallery::prepare([['src' => '/a.png']], 'Дрель')[0];
        $this->assertSame('/a.png', $item['thumb']);
        $this->assertSame('Дрель — Фото 1', $item['alt']);
    }

    public function testLightboxIsDialogWithZoomAndArrows(): void
    {
        $html = Lightbox::drawProductPageLightbox([['src' => '/a.png'], ['src' => '/b.png']], 'box');

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertSame(2, substr_count($html, 'data-sf-lightbox-step='));
        $this->assertSame(2, substr_count($html, 'data-sf-lightbox-zoom='));
        $this->assertSame(2, substr_count($html, 'data-sf-lightbox-go='));
        $this->assertStringNotContainsString('data-sf-lightbox-step=', Lightbox::drawProductPageLightbox([], 'one'));
    }
}
