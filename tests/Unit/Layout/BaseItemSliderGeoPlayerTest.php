<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Base\BaseGeo\BaseGeoList\Layout as BaseGeoList;
use Simflex\Core\Layout\Components\Base\BaseGeo\BaseGeoMain\BaseGeoMainState;
use Simflex\Core\Layout\Components\Base\BaseGeo\BaseGeoMain\Layout as BaseGeoMain;
use Simflex\Core\Layout\Components\Base\BaseGeo\BaseGeoModal\BaseGeoModalStyle;
use Simflex\Core\Layout\Components\Base\BaseGeo\BaseGeoModal\Layout as BaseGeoModal;
use Simflex\Core\Layout\Components\Base\BaseItems\BaseItemsBenefit\Layout as BaseItemsBenefit;
use Simflex\Core\Layout\Components\Base\BasePlayer\BasePlayerAudio\Layout as BasePlayerAudio;
use Simflex\Core\Layout\Components\Base\BasePlayer\BasePlayerWave\Layout as BasePlayerWave;
use Simflex\Core\Layout\Components\Base\BaseSlider\BaseSliderMain\Layout as Slider;
use Simflex\Core\Layout\Components\Base\BaseSlider\BaseSliderMain\BaseSliderMainType;
use Simflex\Core\Layout\Components\Base\BaseSlider\BaseSliderStepItem\Layout as BaseSliderStepItem;
use Simflex\Core\Http\PageAssets;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Base/Item, Base/Slider, Base/Geo, Base/Player (страница Base в Figma, этап 3 плана дизайн-системы)
 */
class BaseItemSliderGeoPlayerTest extends Unit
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

    public function testBenefitLineAndList(): void
    {
        $html = BaseItemsBenefit::drawBaseItemsBenefit(title: 'Доставка', text: 'Бесплатно', icon: 'truck');
        $this->assertStringContainsString('benefit__head', $html);
        $this->assertStringContainsString('benefit__line', $html);
        $this->assertStringNotContainsString('benefit__line', BaseItemsBenefit::drawBaseItemsBenefit(title: 'Без линии', icon: 'truck', line: false));
        $list = BaseItemsBenefit::drawBaseItemsBenefitList([['title' => 'А', 'line' => false], ['title' => 'Б'], ['text' => '']]);
        $this->assertSame(2, substr_count($list, '<li'));
        $this->assertSame(1, substr_count($list, 'benefit__line'));
    }

    public function testSliderMarkupAndSwiperAssets(): void
    {
        $cards = ['<div>1</div>', '<div>2</div>', '<div>3</div>'];
        $html = Slider::drawBaseSliderMain($cards, title: 'Популярное', allLink: '/all');
        $this->assertStringContainsString('data-sf-slider', $html);
        $this->assertStringContainsString('class="slider__viewport swiper"', $html);
        $this->assertSame(3, substr_count($html, 'swiper-slide'));
        $this->assertStringContainsString('aria-roledescription="карусель"', $html);
        $this->assertStringContainsString('aria-label="1 из 3"', $html);
        $this->assertStringContainsString('data-sf-slider-prev', $html);
        $this->assertMatchesRegularExpression('/data-sf-slider-prev[^>]*disabled|disabled[^>]*data-sf-slider-prev/', $html);
        $this->assertSame(2, substr_count($html, 'href="/all"'), 'Показать все: вверху и внизу (на телефоне)');
        $this->assertStringContainsString('<h2 class="slider__title">Популярное</h2>', $html);

        $steps = Slider::drawBaseSliderMain($cards, type: BaseSliderMainType::Steps);
        $this->assertSame(3, substr_count($steps, '<span class="step-indicator__item'));
        $none = Slider::drawBaseSliderMain($cards, type: BaseSliderMainType::None, heading: false);
        $this->assertStringNotContainsString('data-sf-slider-next', $none);
        $this->assertStringNotContainsString('slider__title', $none);

        // swiper подключает компонент
        Slider::initAssets();
        $js = implode(' ', array_column((new \ReflectionProperty(PageAssets::class, 'js'))->getValue(), 1));
        $this->assertStringContainsString('swiper-bundle.min.js', $js);

        $item = BaseSliderStepItem::drawBaseSliderStepItem(active: true);
        $this->assertStringContainsString('step-indicator__item step-indicator__item_active', $item);
    }

    public function testGeoStatesAndList(): void
    {
        $cities = ['Москва', 'Мурманск', 'Омск'];
        $static = BaseGeoMain::drawBaseGeoMain(guess: 'Москва', cities: $cities, id: 'g1');
        $this->assertStringContainsString('data-state="static"', $static);
        $this->assertStringContainsString('Москва?', $static);
        $this->assertMatchesRegularExpression('/geo-main__search"\s+hidden/', $static);

        $dropdown = BaseGeoMain::drawBaseGeoMain(cities: $cities, state: BaseGeoMainState::Dropdown, id: 'g2', query: 'Мо');
        $this->assertStringContainsString('value="Мо"', $dropdown);
        $this->assertStringContainsString('aria-controls="g2-list"', $dropdown);
        $this->assertDoesNotMatchRegularExpression('/id="g2-list"[^>]*\shidden/', $dropdown);
        $this->assertStringContainsString('data-city="Москва"', $dropdown);
        $this->assertStringNotContainsString('data-city="Омск"', $dropdown);

        $empty = BaseGeoList::drawBaseGeoList($cities, 'g3', empty: true);
        $this->assertMatchesRegularExpression('/<li\s+data-sf-geo-empty>/', $empty);

        $modal = BaseGeoModal::drawBaseGeoModal(guess: 'Омск', cities: $cities);
        $this->assertStringContainsString('aria-haspopup="dialog"', $modal);
        $this->assertStringContainsString('data-sf-geo-modal', $modal);
        $this->assertStringNotContainsString('data-sf-geo-specimen', $modal);
        $this->assertStringContainsString('data-sf-geo-specimen', BaseGeoModal::drawBaseGeoModal(open: true, style: BaseGeoModalStyle::Mobile));
    }

    public function testPlayerAndWave(): void
    {
        $html = BasePlayerAudio::drawBasePlayerAudio('/a.mp3', 'Трек', 'Автор', duration: 3725);
        $this->assertStringContainsString('<audio class="player__audio" src="/a.mp3"', $html);
        $this->assertStringContainsString('aria-label="Аудиоплеер: Трек"', $html);
        $this->assertStringContainsString('role="slider"', $html);
        $this->assertStringContainsString('1:02:05', $html);
        $this->assertStringNotContainsString('player__time', BasePlayerAudio::drawBasePlayerAudio('/a.mp3', time: false));

        $wave = BasePlayerWave::drawBasePlayerWave(peaks: [0.1, 1], progress: 0.5);
        $this->assertStringContainsString('--wave-progress: 0.5', $wave);
        $this->assertStringContainsString('aria-hidden="true"', $wave);
        $this->assertStringNotContainsString('role="slider"', $wave);
        $this->assertSame(BasePlayerWave::BARS, substr_count($wave, 'class="player-wave__bar"'));
        $this->assertSame(BasePlayerWave::BARS, substr_count($wave, 'player-wave__bar_played'));
    }
}
