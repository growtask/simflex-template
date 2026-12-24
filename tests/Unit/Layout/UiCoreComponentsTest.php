<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\System\Container;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksContact\UILinksContactSize;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksContact\UILinksContactStyle;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksContact\UILinksContactType;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksContact\Layout as Contact;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksMain\Layout as Link;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksMain\UILinksMainSize;
use Simflex\Core\Layout\Components\UI\UILinks\UILinksMain\UILinksMainStyle;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocialSmall\Layout as Social;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocialSmall\UIButtonsSocialSmallNetwork;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocialSmall\UIButtonsSocialSmallStyle;
use Simflex\Core\Layout\Components\Base\BaseSlider\BaseSliderStep\Layout as StepIndicator;
use Simflex\Core\Layout\Components\Base\BaseSlider\BaseSliderStep\BaseSliderStepSize;
use Simflex\Core\Layout\Components\UI\UITextarea\UITextareaMain\Layout as UITextareaMain;
use Simflex\Core\Layout\Components\UI\UITextarea\UITextareaMain\UITextareaMainLabelPos;
use Simflex\Core\Layout\Components\UI\UITextarea\UITextareaMain\UITextareaMainSize;
use Simflex\Core\Layout\Components\UI\UITextarea\UITextareaMain\UITextareaMainState;
use Simflex\Core\Layout\Components\UI\UITextarea\UITextareaMain\UITextareaMainStyle;

/**
 * Отрисовка новых компонентов UI: классы, атрибуты, экранирование, enum
 */
class UiCoreComponentsTest extends Unit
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

    public function testTextareaClassesCounterAndAria(): void
    {
        $html = UITextareaMain::drawUITextareaMain(
            className: 'extra',
            value: 'абв',
            labelText: 'Комментарий',
            message: 'Слишком коротко',
            id: 'c1',
            style: UITextareaMainStyle::Outline,
            size: UITextareaMainSize::Large,
            state: UITextareaMainState::Error,
            attributes: ['name' => 'comment']
        );

        $this->assertStringContainsString('textarea-style_outline', $html);
        $this->assertStringContainsString('textarea-size_l', $html);
        $this->assertStringContainsString('textarea-state_error', $html);
        $this->assertStringContainsString('extra', $html);
        $this->assertStringContainsString('name="comment"', $html);
        $this->assertStringContainsString('maxlength="300"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="c1-message c1-counter"', $html);
        $this->assertStringContainsString('for="c1"', $html);
        $this->assertStringContainsString('3/300', $html);
    }

    public function testTextareaEscapesValueAndHiddenLabelBecomesAria(): void
    {
        $html = UITextareaMain::drawUITextareaMain(
            value: '</textarea><script>x</script>',
            labelText: 'Поле "A"',
            counter: false,
            labelPos: UITextareaMainLabelPos::Hidden
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;/textarea&gt;', $html);
        $this->assertStringContainsString('aria-label="Поле &quot;A&quot;"', $html);
        $this->assertStringNotContainsString('textarea__counter', $html);
        $this->assertStringNotContainsString('<label', $html);
    }

    public function testLinkExternalAndEscaping(): void
    {
        $html = Link::drawUILinksMain(
            text: '<b>Подробнее</b>',
            href: '/a?x=1&y=2',
            external: true,
            style: UILinksMainStyle::Underline,
            size: UILinksMainSize::ExtraLarge
        );

        $this->assertStringContainsString('link-underline', $html);
        $this->assertStringContainsString('link-size_xl', $html);
        $this->assertStringContainsString('&lt;b&gt;Подробнее&lt;/b&gt;', $html);
        $this->assertStringContainsString('href="/a?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener"', $html);
        $this->assertStringContainsString('visually-hidden', $html);
    }

    public function testLinkInternalHasNoTarget(): void
    {
        $html = Link::drawUILinksMain(text: 'Каталог', href: '/catalog/', iconRight: 'chevron-s-right');

        $this->assertStringNotContainsString('target=', $html);
        $this->assertStringContainsString('link__icon-right', $html);
        $this->assertStringContainsString('#icon-chevron-s-right', $html);
    }

    public function testContactBuildsTelAndMailto(): void
    {
        $phone = Contact::drawUILinksContact(text: '+7 (999) 123-45-67', value: '+7 (999) 123-45-67');
        $this->assertStringContainsString('href="tel:+79991234567"', $phone);
        $this->assertStringContainsString('+7 (999) 123-45-67</span>', $phone);

        $mail = Contact::drawUILinksContact(
            value: 'info@example.com',
            type: UILinksContactType::Email,
            style: UILinksContactStyle::Filled,
            size: UILinksContactSize::Large
        );
        $this->assertStringContainsString('href="mailto:info@example.com"', $mail);
        $this->assertStringContainsString('contact-filled', $mail);
        $this->assertStringContainsString('contact-size_l', $mail);
        $this->assertStringContainsString('info@example.com</span>', $mail);
    }

    public function testSocialLabelIconsAndRel(): void
    {
        $html = Social::drawUIButtonsSocialSmall(UIButtonsSocialSmallNetwork::Vkontakte, 'https://vk.com/x');

        $this->assertStringContainsString('aria-label="VK"', $html);
        $this->assertStringContainsString('social-network_vkontakte', $html);
        $this->assertStringContainsString('#icon-social-vkontakte', $html);
        $this->assertStringContainsString('#icon-social-monochrome-vkontakte', $html);
        $this->assertStringContainsString('rel="noopener"', $html);

        $brand = Social::drawUIButtonsSocialSmall(UIButtonsSocialSmallNetwork::YandexZen, '/z', label: 'Наш Дзен', style: UIButtonsSocialSmallStyle::Brand);
        $this->assertStringContainsString('aria-label="Наш Дзен"', $brand);
        $this->assertStringContainsString('social-network_yandex-zen', $brand);
        $this->assertStringNotContainsString('#icon-social-yandex-zen"', $brand);
        $this->assertStringContainsString('#icon-social-monochrome-yandex-zen', $brand);
    }

    public function testStepIndicatorCountAndActive(): void
    {
        $html = StepIndicator::drawBaseSliderStep(count: 5, active: 2, label: 'Слайды', size: BaseSliderStepSize::Small);

        $this->assertSame(5, substr_count($html, 'class="step-indicator__item'));
        $this->assertSame(1, substr_count($html, 'step-indicator__item_active'));
        $this->assertStringContainsString('step-indicator-size_s', $html);
        $this->assertStringContainsString('aria-label="Слайды"', $html);
        $this->assertStringContainsString('3 / 5', $html);

        // Активная полоса не выходит за пределы
        $clamped = StepIndicator::drawBaseSliderStep(count: 3, active: 99);
        $this->assertStringContainsString('data-active="2"', $clamped);
    }
}
