<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogAction\BlogActionButton\BlogActionButtonType;
use Simflex\Blog\Layout\Components\Blog\BlogAction\BlogActionButton\Layout as Button;
use Simflex\Blog\Layout\Components\Blog\BlogAction\BlogActionProduct\Layout as Product;
use Simflex\Blog\Layout\Components\Blog\BlogAction\BlogActionPromo\BlogActionPromoType;
use Simflex\Blog\Layout\Components\Blog\BlogAction\BlogActionPromo\Layout as Promo;
use Simflex\Blog\Layout\Components\Blog\BlogInteractive\BlogInteractiveAccordion\Layout as Accordion;
use Simflex\Blog\Layout\Components\Blog\BlogInteractive\BlogInteractiveTabs\Layout as Tabs;
use Simflex\Core\Layout\Components\UI\UINavigation\UINavigationContents\Layout as Navigation;

/**
 * Блоки статьи Blog, часть 9d: интерактивные блоки и действия
 */
class BlogInteractiveActionTest extends Unit
{
    public function testAccordionOpensChosenItemAndEscapesTitle(): void
    {
        $this->assertSame('', Accordion::drawBlogInteractiveAccordion());
        $html = Accordion::drawBlogInteractiveAccordion([['title' => '<b>Q1</b>', 'text' => 'A1'], ['title' => 'Q2', 'text' => 'A2']], 2);
        $this->assertStringContainsString('&lt;b&gt;Q1&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Q1', $html);
        $this->assertSame(2, substr_count($html, 'class="accordion '));
    }

    public function testTabsPanelsAndAria(): void
    {
        $html = Tabs::drawBlogInteractiveTabs([['title' => 'Один', 'text' => 'T1'], ['title' => 'Два', 'text' => 'T2']], 2);
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertSame(2, substr_count($html, 'role="tabpanel"'));
        $this->assertSame(1, substr_count($html, 'hidden'));
    }

    public function testNavigationToggleAndLinks(): void
    {
        $links = [['text' => 'Раздел', 'href' => '#a'], ['text' => 'Другой', 'href' => '#b']];
        $open = Navigation::drawUINavigationContents($links, 'Оглавление');
        $this->assertStringContainsString('data-navigation-contents-toggle', $open);
        $this->assertStringContainsString('Скрыть', $open);
        $this->assertStringContainsString('href="#a"', $open);
        $closed = Navigation::drawUINavigationContents($links, 'Оглавление', false);
        $this->assertStringContainsString('Показать', $closed);
        $this->assertStringContainsString('hidden', $closed);
    }

    public function testButtonTypes(): void
    {
        $this->assertSame('', Button::drawBlogActionButton());
        $this->assertSame(1, substr_count(Button::drawBlogActionButton(BlogActionButtonType::Button, 'Начать', '#'), 'btn-primary'));
        $double = Button::drawBlogActionButton(BlogActionButtonType::Double, 'Начать', '#', 'Ещё', '#');
        $this->assertStringContainsString('btn-secondary', $double);
        $banner = Button::drawBlogActionButton(BlogActionButtonType::Banner, 'Да', '#', title: 'Заголовок', description: 'Текст');
        $this->assertStringContainsString('blog-button__title', $banner);
        $this->assertStringNotContainsString('btn-secondary', $banner);
    }

    public function testProductAndPromo(): void
    {
        $this->assertSame('', Product::drawBlogActionProduct());
        $product = Product::drawBlogActionProduct('Товар', '100 ₽', '200 ₽');
        $this->assertStringContainsString('blog-product__old', $product);
        $this->assertStringNotContainsString('blog-product__old', Product::drawBlogActionProduct('Товар', '100 ₽'));
        $this->assertSame('', Promo::drawBlogActionPromo(BlogActionPromoType::Coupon));
        $this->assertStringContainsString('WELCOME10', Promo::drawBlogActionPromo(BlogActionPromoType::Coupon, code: 'WELCOME10', title: 'Скидка'));
        $this->assertStringContainsString('blog-promo-type_event', Promo::drawBlogActionPromo(BlogActionPromoType::Event, title: 'Событие'));
    }
}
