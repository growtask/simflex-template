<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\Spec\SpecModal\Layout as SpecModal;
use Simflex\Catalog\Layout\Components\Catalog\Spec\SpecModal\SpecModalState;
use Simflex\Catalog\Layout\Components\Catalog\Spec\SpecProduct\Layout as SpecProduct;
use Simflex\Catalog\Layout\Components\Catalog\Spec\SpecTable\Layout as SpecTable;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantChoice\Layout as VariantChoice;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantChoice\VariantChoiceType;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantImage\Layout as VariantImage;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantImage\VariantImageStyle;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantModal\Layout as VariantModal;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantModal\VariantModalState;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantProduct\Layout as VariantProduct;
use Simflex\Catalog\Layout\Components\Catalog\Variant\VariantSizeGuide\Layout as VariantSizeGuide;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5d плана дизайн-системы (Figma Catalog/Spec и Catalog/Variant): характеристики и выбор
 * варианта товара
 */
class SpecVariantComponentsTest extends Unit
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

    public function testSpecTableRowsCopyAndHint(): void
    {
        $html = SpecTable::drawSpecTable('Основные', [['name' => '<Вес>', 'value' => '2', 'unit' => 'кг', 'hint' => 'с батареей']]);
        $this->assertStringContainsString('&lt;Вес&gt;', $html);
        $this->assertStringContainsString('data-sf-spec-copy="2 кг"', $html);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertStringNotContainsString('data-sf-spec-copy', SpecTable::drawSpecTable('x', [['name' => 'a', 'value' => 'b']], false));
    }

    public function testSpecProductAndModalStates(): void
    {
        $product = SpecProduct::drawSpecProduct('Дрель', rating: '4.5', bonus: '+10');
        $this->assertStringContainsString('spec-product__rating', $product);
        $this->assertStringNotContainsString('spec-product__cart', $product);

        $groups = [
            ['title' => 'Основные', 'rows' => [['name' => 'a', 'value' => '1']]],
            ['title' => 'Размеры', 'rows' => [['name' => 'b', 'value' => '2']]],
        ];
        $modal = SpecModal::drawSpecModal('spec', $groups, $product);
        $this->assertStringContainsString('role="tablist"', $modal);
        $this->assertStringContainsString('data-sf-spec-search', $modal);
        $this->assertMatchesRegularExpression('/data-group="1"[^>]*hidden/', $modal, 'видна только первая группа');
        $this->assertStringContainsString('Характеристик пока нет', SpecModal::drawSpecModal('empty'));
        $this->assertStringContainsString('aria-busy="true"', SpecModal::drawSpecModal('load', $groups, state: SpecModalState::Loading));
    }

    public function testVariantChoiceTypes(): void
    {
        $options = [['value' => 's', 'label' => 'S'], ['value' => 'm', 'label' => 'M', 'disabled' => true]];
        foreach (VariantChoiceType::cases() as $type) {
            $html = VariantChoice::drawVariantChoice('size', 'Размер', $options, 's', $type, 'Осталось 2');
            $this->assertStringContainsString("variant-choice_type_{$type->value}", $html);
            $this->assertStringContainsString('Осталось 2', $html);
        }
        $tabs = VariantChoice::drawVariantChoice('size', 'Размер', $options, 's', error: 'Выберите размер', guide: 'guide');
        $this->assertMatchesRegularExpression('/value="s"\s+checked/', $tabs);
        $this->assertMatchesRegularExpression('/value="m"\s+disabled/', $tabs);
        $this->assertStringContainsString('data-modal="guide"', $tabs);
        $this->assertStringContainsString('Выберите размер', $tabs);
    }

    public function testVariantProductAndImage(): void
    {
        $this->assertStringNotContainsString('stepper', VariantProduct::drawVariantProduct('Дрель'));
        $this->assertStringContainsString('stepper', VariantProduct::drawVariantProduct('Дрель', quantity: 2));

        $image = VariantImage::drawVariantImage(['/a.png', '/b.png'], id: 5);
        $this->assertSame(2, substr_count($image, 'data-sf-variant-slide'));
        $this->assertSame(2, substr_count($image, 'data-sf-variant-step='));
        $mobile = VariantImage::drawVariantImage(['/a.png', '/b.png'], id: 5, style: VariantImageStyle::Mobile);
        $this->assertStringNotContainsString('data-sf-variant-step=', $mobile);
    }

    public function testVariantModalPreparesEveryVariant(): void
    {
        $choice = VariantChoice::drawVariantChoice('size', 'Размер', [['value' => 's', 'label' => 'S']]);
        $html = VariantModal::drawVariantModal('v', ['title' => 'Футболка', 'price' => 100.0], [$choice], [
            ['values' => ['size' => 's'], 'id' => 7, 'price' => 200.0, 'inStock' => false],
        ]);
        $this->assertSame(2, substr_count($html, 'data-sf-variant-view '), 'товар и один вариант');
        $this->assertStringContainsString('data-values="{&quot;size&quot;:&quot;s&quot;}"', $html);
        $this->assertStringContainsString('data-sf-product-cart-notify="7"', $html, 'нет в наличии — заявка');
        $this->assertStringContainsString('У товара нет вариантов', VariantModal::drawVariantModal('e', []));
        $this->assertStringContainsString('aria-busy="true"', VariantModal::drawVariantModal('l', [], state: VariantModalState::Loading));
    }

    public function testSizeGuideConvertsToInches(): void
    {
        $this->assertSame('34,6–36,2', VariantSizeGuide::toInches('88–92'));
        $html = VariantSizeGuide::drawVariantSizeGuide('g', ['Грудь'], [['size' => 'S', 'values' => ['88–92']]]);
        $this->assertStringContainsString('data-cm="88–92" data-in="34,6–36,2"', $html);
    }
}
