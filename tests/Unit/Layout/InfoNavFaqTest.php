<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Info\Faq\InfoFaq\InfoFaqTheme;
use Simflex\Core\Layout\Components\Info\Faq\InfoFaq\Layout as InfoFaq;
use Simflex\Core\Layout\Components\Info\Nav\InfoNav\InfoNavTheme;
use Simflex\Core\Layout\Components\Info\Nav\InfoNav\Layout as InfoNav;
use Simflex\Core\System\Container;

/**
 * Отрисовка Info/Nav/InfoNav и Info/Faq/InfoFaq: разметка, темы, доступность
 */
class InfoNavFaqTest extends Unit
{
    private mixed $config = null;

    protected function _before(): void
    {
        // Иконки берут тему из конфига сайта
        $this->config = Container::get('config');
        Container::set('config', (object)['theme' => 'default']);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
    }

    public function testNavGroupsCurrentPageAndLine(): void
    {
        $html = InfoNav::drawInfoNav(
            pages: [['text' => 'FAQ <b>', 'href' => '/faq', 'active' => true], ['text' => '', 'href' => '/skip']],
            links: [['text' => 'Оферта', 'href' => '/offer']],
            theme: InfoNavTheme::Dark
        );

        $this->assertStringContainsString('aria-label="Информационные страницы"', $html);
        $this->assertStringContainsString('info-nav-theme_dark', $html);
        $this->assertStringContainsString('tab-soft tab-size_s tab-theme_dark active', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('FAQ &lt;b&gt;', $html);
        $this->assertStringNotContainsString('/skip', $html);
        $this->assertStringContainsString('info-nav__line', $html);
        $this->assertSame(1, substr_count($html, 'tab__icon-right'));
    }

    public function testNavWithOneGroupAndEmpty(): void
    {
        $html = InfoNav::drawInfoNav(links: [['text' => 'Оферта', 'href' => '/offer']]);

        $this->assertStringNotContainsString('info-nav__line', $html);
        $this->assertSame('', InfoNav::drawInfoNav());
    }

    public function testFaqColumnsAndAccordions(): void
    {
        $items = [];
        foreach (['Первый <i>', 'Второй', 'Третий'] as $title) {
            $items[] = ['title' => $title, 'text' => '<p>Ответ</p>'];
        }
        $html = InfoFaq::drawInfoFaq(
            groups: [['title' => 'Заказ', 'items' => $items], ['items' => [$items[1]]], ['title' => 'Пусто']],
            theme: InfoFaqTheme::Dark
        );

        $this->assertStringContainsString('<h2 class="info-faq__title">Заказ</h2>', $html);
        $this->assertStringNotContainsString('Пусто', $html);
        $this->assertSame(1, substr_count($html, 'info-faq__line'));
        // три вопроса — две колонки (2 и 1), один вопрос — одна
        $this->assertSame(3, substr_count($html, 'class="info-faq__column"'));
        $this->assertSame(4, substr_count($html, 'data-multiple-open'));
        $this->assertStringContainsString('accordion-filled accordion-size_m accordion-theme_dark', $html);
        $this->assertStringContainsString('Первый &lt;i&gt;', $html);
        $this->assertStringContainsString('<p>Ответ</p>', $html);
    }

    public function testFaqEmpty(): void
    {
        $this->assertSame('', InfoFaq::drawInfoFaq(groups: [['title' => 'Пусто', 'items' => []]]));
    }
}
