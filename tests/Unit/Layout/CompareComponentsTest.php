<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareCard\CompareCardStyle;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareCard\Layout as Card;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareModal\Layout as Modal;
use Simflex\Catalog\Layout\Components\Catalog\Compare\ComparePanel\Layout as Panel;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareSection\Layout as Section;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareState\CompareStateType;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareState\Layout as State;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareValue\CompareValueType;
use Simflex\Catalog\Layout\Components\Catalog\Compare\CompareValue\Layout as Value;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5f плана дизайн-системы (Figma Catalog/Compare): сравнение товаров
 */
class CompareComponentsTest extends Unit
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

    public function testValueTypes(): void
    {
        $this->assertStringContainsString('нет данных', Value::drawCompareValue());
        $this->assertStringContainsString('Да', Value::drawCompareValue(type: CompareValueType::Yes));
        $best = Value::drawCompareValue('<5>', CompareValueType::Best, 'мм', true);
        $this->assertStringContainsString('лучшее значение', $best);
        $this->assertStringContainsString('data-sf-compare-copy="&lt;5&gt; мм"', $best);
    }

    public function testSectionMarksSameRows(): void
    {
        $html = Section::drawCompareSection('Характеристики', rows: [
            ['title' => 'Цвет', 'cells' => ['красный', 'красный']],
            ['title' => 'Вес', 'cells' => ['1', '2']],
        ]);
        $this->assertSame(1, substr_count($html, 'data-same'));
        $this->assertStringContainsString('aria-expanded="true"', $html);
    }

    public function testCardStyles(): void
    {
        $full = Card::drawCompareCard(3, 'Товар', 100, inStock: false, stockText: 'Нет');
        $this->assertStringContainsString('data-sf-product-cart-notify="3"', $full);
        $this->assertStringContainsString('data-sf-product-action="remove"', $full);

        $sticky = Card::drawCompareCard(3, 'Товар', 100, style: CompareCardStyle::Sticky);
        $this->assertStringContainsString('data-sf-compare-buy="3"', $sticky);
        $this->assertStringNotContainsString('data-sf-product-action', $sticky);
    }

    public function testPanelModalAndStates(): void
    {
        $categories = [['title' => '<Чехлы>', 'count' => 2, 'active' => true]];
        $panel = Panel::drawComparePanel(['<b>1</b>'], $categories, differences: false);
        $this->assertStringContainsString('&lt;Чехлы&gt;', $panel);
        $this->assertStringNotContainsString('data-sf-compare-diff', $panel);
        $this->assertStringContainsString('data-sf-compare-next', $panel);

        $this->assertStringContainsString('aria-current="page"', Modal::drawCompareModal('cmp', $categories));
        $this->assertStringContainsString('пока нечего', Modal::drawCompareModal('cmp', []));
        $this->assertStringContainsString('aria-busy="true"', State::drawCompareState(CompareStateType::Loading));
    }
}
