<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\BaseItemsBenefitAlign;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\BaseItemsBenefitLayout;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\BaseItemsBenefitSize;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\BaseItemsBenefitType;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\Layout as Benefit;
use Simflex\Core\System\Container;

/**
 * Отрисовка Base/BaseItems/BaseItemsBenefit: размеры, enum, доступность
 */
class ItemBenefitTest extends Unit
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

    public function testBenefitClassesAndMarker(): void
    {
        $html = Benefit::drawBaseItemsBenefit(
            title: 'Доставка <i>',
            text: 'Быстро',
            icon: 'clock',
            size: BaseItemsBenefitSize::Large,
            layout: BaseItemsBenefitLayout::Horizontal,
            align: BaseItemsBenefitAlign::Center,
            card: true,
            className: 'extra'
        );

        $this->assertStringStartsWith('<li', ltrim($html));
        $this->assertStringContainsString('benefit-size_l', $html);
        $this->assertStringContainsString('benefit-type_icon', $html);
        $this->assertStringContainsString('benefit-layout_horizontal', $html);
        // У horizontal выравнивание всегда по левому краю
        $this->assertStringContainsString('benefit-align_left', $html);
        $this->assertStringNotContainsString('benefit-align_center', $html);
        $this->assertStringContainsString('benefit-card', $html);
        $this->assertStringContainsString('extra', $html);
        $this->assertStringContainsString('marker-size_l', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('<h3 class="benefit__title">Доставка &lt;i&gt;</h3>', $html);
    }

    public function testBenefitNumberLinkAndBadge(): void
    {
        $html = Benefit::drawBaseItemsBenefit(
            title: 'Шаг',
            text: 'Текст',
            number: '01',
            type: BaseItemsBenefitType::Number,
            size: BaseItemsBenefitSize::Small,
            link: ['text' => 'Подробнее', 'href' => '/about'],
            badge: '24/7',
            headingLevel: 4
        );

        $this->assertStringContainsString('benefit__number">01<', $html);
        $this->assertStringNotContainsString('marker', $html);
        $this->assertStringContainsString('<h4 class="benefit__title">', $html);
        $this->assertStringContainsString('href="/about"', $html);
        $this->assertStringContainsString('aria-label="Подробнее: Шаг"', $html);
        $this->assertStringContainsString('link-size_s', $html);
        $this->assertStringContainsString('24/7', $html);
        // бейдж benefit (Figma): secondary m со значком часов
        $this->assertStringContainsString('badge badge-secondary badge-size_m benefit__badge', $html);
        $this->assertStringContainsString('#icon-clock', $html);
    }

    public function testBenefitIgnoresLinkWithoutHref(): void
    {
        $html = Benefit::drawBaseItemsBenefit(title: 'A', link: ['text' => 'Подробнее', 'href' => '']);

        $this->assertStringNotContainsString('benefit__link', $html);
    }

    public function testBenefitList(): void
    {
        $html = Benefit::drawBaseItemsBenefitList(
            items: [
                ['title' => 'Один', 'icon' => 'clock'],
                ['icon' => 'file'],
                ['title' => 'Два', 'text' => 'Текст'],
            ],
            className: 'list-extra',
            itemClassName: 'item-extra'
        );

        $this->assertStringStartsWith('<ul class="benefit-list list-extra"', $html);
        $this->assertSame(2, substr_count($html, '<li'));
        $this->assertSame(2, substr_count($html, 'item-extra'));
        $this->assertSame('', Benefit::drawBaseItemsBenefitList(items: []));
    }
}
