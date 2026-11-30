<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterCategory\Layout as FilterCategory;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterCheck\Layout as FilterCheck;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterFast\Layout as FilterFast;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterModal\Layout as FilterModal;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterModal\FilterModalState;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterModal\FilterModalType;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterPanel\FilterPanelStyle;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterPanel\Layout as FilterPanel;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterRadio\Layout as FilterRadio;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterRange\Layout as FilterRange;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterSelector\Layout as FilterSelector;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterSidebar\Layout as FilterSidebar;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterSort\Layout as FilterSort;
use Simflex\Catalog\Layout\Components\Catalog\Filter\FilterSwitch\Layout as FilterSwitch;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingBrand\Layout as ListingBrand;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingBrandHead\Layout as ListingBrandHead;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingBrands\Layout as ListingBrands;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingCarousel\Layout as ListingCarousel;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingCollections\Layout as ListingCollections;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingEmpty\Layout as ListingEmpty;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingEmpty\ListingEmptyType;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingHead\Layout as ListingHead;
use Simflex\Catalog\Layout\Components\Catalog\Listing\ListingHead\ListingHeadView;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Компоненты каталога, часть 5c плана дизайн-системы (Figma Catalog/Filter и Catalog/Listing): группы фильтров, быстрые фильтры,
 * сортировка, панель, окна и компоненты списка товаров и брендов
 */
class FilterListingComponentsTest extends Unit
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

    public function testSelectorGroupHeadAndFolding(): void
    {
        $open = FilterSelector::drawFilterSelector('Бренд', '<i>тело</i>', 'Подсказка');
        $this->assertStringContainsString('aria-expanded="true"', $open);
        $this->assertStringContainsString('role="tooltip"', $open);
        $this->assertStringContainsString('data-sf-filter-reset hidden', $open, 'сброс скрыт, пока ничего не выбрано');
        $this->assertStringContainsString('<i>тело</i>', $open);

        $closed = FilterSelector::drawFilterSelector('Бренд', 'x', open: false);
        $this->assertStringContainsString('aria-expanded="false"', $closed);
        $this->assertMatchesRegularExpression('/filter-selector__body"[^>]*hidden/', $closed);

        $static = FilterSelector::drawFilterSelector('Бренд', 'x', open: false, foldable: false);
        $this->assertStringContainsString('filter-selector_static', $static);
        $this->assertStringContainsString('aria-expanded="true"', $static, 'у нескладываемой группы тело всегда открыто');
    }

    public function testRangeCheckRadioSwitchFieldsCarryNames(): void
    {
        $range = FilterRange::drawFilterRange('Цена', 'price', 0, 1000, 100, 500);
        $this->assertStringContainsString('name="price_from"', $range);
        $this->assertStringContainsString('name="price_to"', $range);
        $this->assertStringContainsString('data-sf-filter-group', $range);

        $items = [
            ['label' => 'Bosch <b>', 'value' => 'b', 'count' => 5, 'checked' => true],
            ['label' => 'Makita', 'value' => 'm'],
            ['label' => 'DeWalt', 'value' => 'd', 'disabled' => true],
        ];
        $check = FilterCheck::drawFilterCheck('Бренд', 'brand', $items, search: true, limit: 2);
        $this->assertStringContainsString('name="brand[]"', $check);
        $this->assertStringContainsString('Bosch &lt;b&gt;', $check, 'значения экранируются');
        $this->assertStringContainsString('filter-check__count', $check);
        $this->assertStringContainsString('data-sf-filter-search', $check);
        $this->assertStringContainsString('data-sf-filter-more', $check);
        $this->assertSame(1, substr_count($check, 'data-extra hidden'), 'за пределом limit — одно значение скрыто');
        $this->assertStringNotContainsString('data-sf-filter-more', FilterCheck::drawFilterCheck('Бренд', 'brand', $items, limit: 3));
        $this->assertStringContainsString('aria-busy="true"', FilterCheck::drawFilterCheck('Бренд', 'brand', [], loading: true));
        $this->assertStringContainsString('Ничего не найдено', FilterCheck::drawFilterCheck('Бренд', 'brand', []));

        $radio = FilterRadio::drawFilterRadio('Наличие', 'stock', [['label' => 'Любое', 'value' => 'any', 'checked' => true], ['label' => 'В наличии', 'value' => 'in']]);
        $this->assertSame(2, substr_count($radio, 'type="radio"'));
        $this->assertSame(2, substr_count($radio, 'name="stock"'));

        $switch = FilterSwitch::drawFilterSwitch('Новинка', 'new', true, 'Подсказка');
        $this->assertStringContainsString('name="new"', $switch);
        $this->assertStringContainsString('checked', $switch);
        $this->assertStringContainsString('aria-label="Новинка"', $switch);
    }

    public function testCategoryFastSortParts(): void
    {
        $category = FilterCategory::drawFilterCategory([
            ['label' => 'Дрели', 'link' => '/d', 'count' => 3, 'active' => true],
            ['label' => 'Пилы', 'link' => '/s'],
        ], backLink: '/back');
        $this->assertStringContainsString('filter-category__back', $category);
        $this->assertSame(1, substr_count($category, 'aria-current="page"'));
        $this->assertStringNotContainsString('filter-category__back', FilterCategory::drawFilterCategory([]));

        $fast = FilterFast::drawFilterFast('f1', 'Бренд', 'тело', 'Найдено: 5', active: true);
        $this->assertStringContainsString('aria-controls="f1"', $fast);
        $this->assertStringContainsString('aria-haspopup="dialog"', $fast);
        $this->assertStringContainsString('Найдено: 5', $fast);
        $this->assertMatchesRegularExpression('/filter-fast__pop"[^>]*hidden/', $fast);
        $this->assertDoesNotMatchRegularExpression('/filter-fast__pop"[^>]*hidden/', FilterFast::drawFilterFast('f2', 'Бренд', 'x', open: true));

        $sort = FilterSort::drawFilterSort([['label' => 'Популярные', 'value' => 'p'], ['label' => 'Дешёвые', 'value' => 'c']], 'c', 'order');
        $this->assertStringContainsString('name="order" value="c"', $sort);
        $this->assertSame(1, substr_count($sort, 'aria-selected="true"'));
        $this->assertStringContainsString('role="listbox"', $sort);
        $this->assertStringContainsString('Дешёвые', $sort, 'на кнопке название выбранного порядка');
    }

    public function testPanelSidebarModal(): void
    {
        $panel = FilterPanel::drawFilterPanel(['<b class="fast"></b>'], '<i class="sort"></i>', [['label' => 'Bosch', 'value' => 'bosch'], ['label' => 'Новинки', 'value' => 'new']], modalId: 'filters');
        $this->assertStringContainsString('data-modal="filters"', $panel);
        $this->assertSame(2, substr_count($panel, 'data-value='));
        $this->assertStringContainsString('data-sf-panel-reset', $panel);
        $this->assertStringContainsString('class="fast"', $panel);
        $this->assertStringNotContainsString('filter-panel__tags', FilterPanel::drawFilterPanel(), 'без выбранного — без линии и тегов');
        $this->assertStringContainsString('filter-panel_view_mobile', FilterPanel::drawFilterPanel(style: FilterPanelStyle::Mobile));

        $sidebar = FilterSidebar::drawFilterSidebar('side', '<p>группы</p>', 'Найдено: 135', inline: true);
        $this->assertStringContainsString('filter-sidebar', $sidebar);
        $this->assertStringContainsString('data-sf-filter-apply', $sidebar);
        $this->assertStringContainsString('data-sf-filter-clear', $sidebar);
        $this->assertStringContainsString('Найдено: 135', $sidebar);
        $this->assertStringContainsString('<p>группы</p>', $sidebar);

        $modal = FilterModal::drawFilterModal('m1', '<p>группы</p>', found: 'Найдено: 7');
        $this->assertStringContainsString('<p>группы</p>', $modal);
        $this->assertStringContainsString('filter-modal__apply', $modal);
        $this->assertStringContainsString('aria-busy="true"', FilterModal::drawFilterModal('m2', state: FilterModalState::Loading));
        $this->assertStringContainsString('Нет фильтров', FilterModal::drawFilterModal('m3', state: FilterModalState::Empty));
        $list = FilterModal::drawFilterModal('m4', groups: [['label' => 'Бренд', 'value' => 'Makita']], type: FilterModalType::List);
        $this->assertStringContainsString('filter-modal__groups', $list);
        $this->assertStringContainsString('Makita', $list);
    }

    public function testListingHeadCollectionsEmpty(): void
    {
        $head = ListingHead::drawListingHead('Инструмент', '135 товаров', '/back', panel: '<div class="panel"></div>', view: ListingHeadView::List);
        $this->assertStringContainsString('<h1 class="listing-head__h1">Инструмент</h1>', $head);
        $this->assertStringContainsString('data-view="list"', $head);
        $this->assertStringContainsString('class="panel"', $head);
        $this->assertSame(1, substr_count($head, 'aria-pressed="true"'), 'выбран один вид');
        $this->assertStringNotContainsString('listing-head__back', ListingHead::drawListingHead('Инструмент'));

        $collections = ListingCollections::drawListingCollections([['label' => 'Хиты', 'link' => '/h', 'active' => true], ['label' => 'Новинка', 'link' => '/n']]);
        $this->assertSame(1, substr_count($collections, 'aria-current="true"'));
        $this->assertSame(2, substr_count($collections, '<a '));

        $filters = ListingEmpty::drawListingEmpty();
        $this->assertStringContainsString('Сбросить фильтры', $filters);
        $this->assertStringContainsString('data-sf-listing-reset', $filters, 'без ссылки главная кнопка — кнопка с событием');
        $search = ListingEmpty::drawListingEmpty(ListingEmptyType::Search, primaryLink: '/catalog');
        $this->assertStringContainsString('Очистить поиск', $search);
        $this->assertStringNotContainsString('data-sf-listing-reset', $search);
        $this->assertStringNotContainsString('В каталог', ListingEmpty::drawListingEmpty(secondaryLabel: ''));
    }

    public function testBrandsAndCarousel(): void
    {
        $brand = ListingBrand::drawListingBrand('Bosch <i>', '/b', count: '120 товаров');
        $this->assertStringContainsString('href="/b"', $brand);
        $this->assertStringContainsString('Bosch &lt;i&gt;', $brand);
        $this->assertStringContainsString('120 товаров', $brand);

        $brands = ListingBrands::drawListingBrands(['A' => [['name' => 'Acme'], ['name' => 'Alpha']], 'B' => [['name' => 'Bosch']]]);
        $this->assertSame(3, substr_count($brands, 'class="listing-brand '));
        $this->assertSame(2, substr_count($brands, 'listing-brands__group"'));
        $this->assertSame(2, substr_count($brands, 'class="listing-brands__letter" href'), 'активны только буквы с брендами');
        $this->assertStringContainsString('listing-brands__letter_off', $brands);

        $head = ListingBrandHead::drawListingBrandHead('Bosch', 'Описание', '120 товаров');
        $this->assertStringContainsString('<h1 class="listing-brand-head__name">Bosch</h1>', $head);
        $this->assertStringContainsString('Описание', $head);

        $carousel = ListingCarousel::drawListingCarousel(['<div class="c1"></div>', '<div class="c2"></div>'], allLink: '/all');
        $this->assertStringContainsString('listing-carousel', $carousel);
        $this->assertStringContainsString('Вам может понравиться', $carousel);
        $this->assertStringContainsString('href="/all"', $carousel);
        $this->assertStringContainsString('class="c2"', $carousel);
    }
}
