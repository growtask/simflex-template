<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Action\BlogButton\BlogButtonType;
use Simflex\Blog\Layout\Components\Blog\Action\BlogButton\Layout as Button;
use Simflex\Blog\Layout\Components\Blog\Action\BlogProduct\Layout as Product;
use Simflex\Blog\Layout\Components\Blog\Action\BlogPromo\BlogPromoType;
use Simflex\Blog\Layout\Components\Blog\Action\BlogPromo\Layout as Promo;
use Simflex\Blog\Layout\Components\Blog\Interactive\BlogAccordion\Layout as Accordion;
use Simflex\Blog\Layout\Components\Blog\Interactive\BlogTabs\Layout as Tabs;
use Simflex\Core\Layout\Components\UI\Navigation\NavigationContents\Layout as Navigation;

/**
 * Блоки статьи Blog, часть 9d: интерактивные блоки и действия
 */
class BlogInteractiveActionTest extends Unit
{
    public function testAccordionOpensChosenItemAndEscapesTitle(): void
    {
        $this->assertSame('', Accordion::drawBlogAccordion());
        $html = Accordion::drawBlogAccordion([['title' => '<b>Q1</b>', 'text' => 'A1'], ['title' => 'Q2', 'text' => 'A2']], 2);
        $this->assertStringContainsString('&lt;b&gt;Q1&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Q1', $html);
        $this->assertSame(2, substr_count($html, 'class="accordion '));
    }

    public function testTabsPanelsAndAria(): void
    {
        $html = Tabs::drawBlogTabs([['title' => 'Один', 'text' => 'T1'], ['title' => 'Два', 'text' => 'T2']], 2);
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertSame(2, substr_count($html, 'role="tabpanel"'));
        $this->assertSame(1, substr_count($html, 'hidden'));
    }

    public function testNavigationToggleAndLinks(): void
    {
        $links = [['text' => 'Раздел', 'href' => '#a'], ['text' => 'Другой', 'href' => '#b']];
        $open = Navigation::drawNavigationContents($links, 'Оглавление');
        $this->assertStringContainsString('data-navigation-contents-toggle', $open);
        $this->assertStringContainsString('Скрыть', $open);
        $this->assertStringContainsString('href="#a"', $open);
        $closed = Navigation::drawNavigationContents($links, 'Оглавление', false);
        $this->assertStringContainsString('Показать', $closed);
        $this->assertStringContainsString('hidden', $closed);
    }

    public function testButtonTypes(): void
    {
        $this->assertSame('', Button::drawBlogButton());
        $this->assertSame(1, substr_count(Button::drawBlogButton(BlogButtonType::Button, 'Начать', '#'), 'btn-primary'));
        $double = Button::drawBlogButton(BlogButtonType::Double, 'Начать', '#', 'Ещё', '#');
        $this->assertStringContainsString('btn-secondary', $double);
        $banner = Button::drawBlogButton(BlogButtonType::Banner, 'Да', '#', title: 'Заголовок', description: 'Текст');
        $this->assertStringContainsString('blog-button__title', $banner);
        $this->assertStringNotContainsString('btn-secondary', $banner);
    }

    public function testProductAndPromo(): void
    {
        $this->assertSame('', Product::drawBlogProduct());
        $product = Product::drawBlogProduct('Товар', '100 ₽', '200 ₽');
        $this->assertStringContainsString('blog-product__old', $product);
        $this->assertStringNotContainsString('blog-product__old', Product::drawBlogProduct('Товар', '100 ₽'));
        $this->assertSame('', Promo::drawBlogPromo(BlogPromoType::Coupon));
        $this->assertStringContainsString('WELCOME10', Promo::drawBlogPromo(BlogPromoType::Coupon, code: 'WELCOME10', title: 'Скидка'));
        $this->assertStringContainsString('blog-promo-type_event', Promo::drawBlogPromo(BlogPromoType::Event, title: 'Событие'));
    }
}
