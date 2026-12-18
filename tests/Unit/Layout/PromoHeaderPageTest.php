<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\Header\HeaderLink\Layout as HeaderLink;
use Simflex\Core\Layout\Components\Promo\Header\HeaderModal\Layout as HeaderModal;
use Simflex\Core\Layout\Components\Promo\Header\HeaderStatic\HeaderStaticTheme;
use Simflex\Core\Layout\Components\Promo\Header\HeaderStatic\Layout as HeaderStatic;
use Simflex\Core\Layout\Components\Promo\Header\HeaderTicker\Layout as HeaderTicker;
use Simflex\Core\Layout\Components\Promo\Header\HeaderTimer\Layout as HeaderTimer;
use Simflex\Core\Layout\Components\Promo\Page\PageCategory\Layout as PageCategory;
use Simflex\Core\Layout\Components\Promo\Page\PageMain\Layout as PageMain;
use Simflex\Core\Layout\Components\Promo\Page\PageMain\PageMainTheme;
use Simflex\Core\System\Container;

/**
 * Отрисовка Promo/Header (static, ticker, timer, link, modal) и Promo/Page (main, category)
 */
class PromoHeaderPageTest extends Unit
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

    private function slides(int $count): array
    {
        $slides = [];
        for ($i = 1; $i <= $count; $i++) {
            $slides[] = ['title' => "Слайд $i <b>", 'text' => "Текст $i", 'image' => "/img/$i.jpg", 'buttonText' => 'Подробнее', 'buttonLink' => "/p-$i", 'leftText' => 'Слева', 'leftLink' => "/l-$i"];
        }
        return $slides;
    }

    public function testStaticEmptyWithoutText(): void
    {
        $this->assertSame('', HeaderStatic::drawHeaderStatic(text: ' '));
    }

    public function testStaticMarkupKeyAndRemember(): void
    {
        $html = HeaderStatic::drawHeaderStatic(text: 'Акция <b>', buttonText: 'Смотреть', buttonLink: '/sale', theme: HeaderStaticTheme::Dark);

        $key = HeaderStatic::getKey('Акция <b>', 'Смотреть', '/sale');
        $this->assertStringContainsString('header-static-theme_dark', $html);
        $this->assertStringContainsString('data-header-banner="' . $key . '"', $html);
        $this->assertStringContainsString('Акция &lt;b&gt;', $html);
        $this->assertStringContainsString('header-static__button', $html);
        $this->assertStringContainsString('aria-label="Закрыть"', $html);
        $this->assertStringContainsString('data-header-banner-close', $html);
        $this->assertStringContainsString('localStorage', $html);

        $noMemory = HeaderStatic::drawHeaderStatic(text: 'Акция', remember: false);
        $this->assertStringContainsString('data-remember="0"', $noMemory);
        $this->assertStringNotContainsString('localStorage', $noMemory);
        $this->assertDoesNotMatchRegularExpression('/header-static__button(?!s)/', $noMemory);
    }

    public function testTickerRepeatsAndHidesCopy(): void
    {
        $this->assertSame('', HeaderTicker::drawHeaderTicker(items: ['', ' ']));
        $html = HeaderTicker::drawHeaderTicker(items: ['Раз <i>', ['text' => 'Два', 'link' => '/two']], duration: 1);

        $this->assertStringContainsString('Раз &lt;i&gt;', $html);
        $this->assertStringContainsString('href="/two"', $html);
        $this->assertStringContainsString('--header-ticker-duration:5s', $html);
        // Два списка: второй скрыт от скринридеров и фокуса
        $this->assertSame(2, substr_count($html, '<ul class="header-ticker__list"'));
        $this->assertSame(1, substr_count($html, 'aria-hidden="true" inert'));
    }

    public function testTimerPartsAndExpiry(): void
    {
        $now = 1_800_000_000;
        $this->assertSame('', HeaderTimer::drawHeaderTimer(endsAt: $now - 1, now: $now, text: 'Конец'));
        $this->assertSame('', HeaderTimer::drawHeaderTimer(endsAt: 0, now: $now, text: 'Конец'));

        $html = HeaderTimer::drawHeaderTimer(
            endsAt: $now + 2 * 86400 + 14 * 3600 + 35 * 60 + 8,
            now: $now,
            text: 'Скидки закончатся через',
            buttonText: 'В каталог',
            buttonLink: '/shop'
        );
        $this->assertStringContainsString('data-ends-at="' . ($now + 225308) . '"', $html);
        $this->assertStringContainsString('data-now="' . $now . '"', $html);
        foreach (['02', '14', '35', '08'] as $value) {
            $this->assertStringContainsString('<span class="header-timer__value">' . $value . '</span>', $html);
        }
        $this->assertStringContainsString('aria-label="Осталось: 2 д 14 ч 35 мин"', $html);
        $this->assertStringContainsString('data-header-banner-close', $html);
        $this->assertStringContainsString('header-timer__button', $html);
    }

    public function testLinkTagAndEmpty(): void
    {
        $this->assertSame('', HeaderLink::drawHeaderLink(text: ''));
        $this->assertStringContainsString('<a ', HeaderLink::drawHeaderLink(text: 'Каталог', link: '/c'));
        $this->assertStringContainsString('<span ', HeaderLink::drawHeaderLink(text: 'Каталог'));
    }

    public function testModalParts(): void
    {
        $this->assertSame('', HeaderModal::drawHeaderModal());
        $html = HeaderModal::drawHeaderModal(title: 'Скидки!', text: 'Не упустите!', buttonText: 'В каталог', buttonLink: '/c');
        $this->assertStringContainsString('header-modal__title', $html);
        $this->assertStringContainsString('header-modal__button', $html);
        $this->assertStringNotContainsString('header-modal__button', HeaderModal::drawHeaderModal(title: 'Скидки!', buttonText: 'Нет ссылки'));
    }

    public function testPageMainSingleSlideHasNoControls(): void
    {
        $this->assertSame('', PageMain::drawPageMain(slides: [['text' => 'без заголовка']]));
        $html = PageMain::drawPageMain(slides: $this->slides(1), label: 'Главный баннер');

        $this->assertStringContainsString('aria-roledescription="carousel"', $html);
        $this->assertStringNotContainsString('data-page-main', $html);
        $this->assertStringNotContainsString('page-main__arrows', $html);
        $this->assertStringNotContainsString('step-indicator', $html);
        $this->assertStringContainsString('<h1 class="page-main__title">', $html);
        $this->assertStringContainsString('page-main__left', $html);
    }

    public function testPageMainSlidesArrowsAndSteps(): void
    {
        $html = PageMain::drawPageMain(slides: $this->slides(3), autoplay: false, interval: 4000, headingLevel: 2, theme: PageMainTheme::Dark);

        $this->assertStringContainsString('page-main-theme_dark', $html);
        $this->assertStringContainsString('data-autoplay="0"', $html);
        $this->assertStringContainsString('data-interval="4000"', $html);
        $this->assertSame(3, substr_count($html, 'class="page-main__slide"'));
        $this->assertSame(1, substr_count($html, 'loading="eager"'));
        $this->assertSame(2, substr_count($html, 'inert=""'));
        $this->assertStringContainsString('data-page-main-prev', $html);
        $this->assertStringContainsString('data-page-main-next', $html);
        $this->assertSame(3, substr_count($html, 'class="step-indicator__item'));
        $this->assertStringContainsString('Слайд 1 &lt;b&gt;', $html);
        $this->assertStringContainsString('<h2 class="page-main__title">', $html);

        $bare = PageMain::drawPageMain(slides: $this->slides(2), arrows: false, steps: false);
        $this->assertStringNotContainsString('page-main__arrows', $bare);
        $this->assertStringNotContainsString('step-indicator', $bare);
    }

    public function testPageCategoryMovesButtonLeft(): void
    {
        $slides = [['title' => 'Кухни', 'buttonText' => 'Смотреть', 'buttonLink' => '/k'], ['title' => 'Шкафы']];
        $html = PageCategory::drawPageCategory(slides: $slides);

        $this->assertStringContainsString('page-category', $html);
        $this->assertStringNotContainsString('page-main__button', $html);
        $this->assertSame(1, substr_count($html, 'page-main__left'));
    }
}
