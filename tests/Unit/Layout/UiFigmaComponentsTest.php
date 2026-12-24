<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsMain\UIButtonsMainSize;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsMain\Layout as Button;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsMenu\UIButtonsMenuDirection;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsMenu\Layout as UIButtonsMenu;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsFeedback\UIButtonsFeedbackType;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsFeedback\Layout as UIButtonsFeedback;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocial\UIButtonsSocialStyle;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocial\UIButtonsSocialType;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsSocial\Layout as UIButtonsSocial;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersDots\Layout as UILoadersDots;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersMain\Layout as LoaderIcon;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersInline\Layout as UILoadersInline;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersOverlay\Layout as UILoadersOverlay;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersProgress\Layout as Progress;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersProgressLabel\Layout as ProgressLabel;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersRing\Layout as Ring;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersSkeletonCard\Layout as SkeletonCard;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersSteps\Layout as Steps;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersProgress\UILoadersProgressType;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesRadioColor\Layout as RadioColor;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesRadioColor\UISwitchesRadioColorValue;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersSkeleton\Layout as Skeleton;
use Simflex\Core\Layout\Components\UI\UILoaders\UILoadersSkeleton\UILoadersSkeletonShape;
use Simflex\Core\Layout\Components\UI\UIRange\UIRangeMain\Layout as Range;
use Simflex\Core\Layout\Components\UI\UIRange\UIRangeMain\UIRangeMainType;
use Simflex\Core\Layout\Components\UI\UIRange\UIRangeMain\UIRangeMainWidth;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarMain\Layout as Scrollbar;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarMain\UIScrollbarMainDirection;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarMain\UIScrollbarMainSize;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarMain\UIScrollbarMainStyle;
use Simflex\Core\Layout\Components\UI\UISelector\UISelectorMain\Layout as Selector;
use Simflex\Core\Layout\Components\UI\UISelector\UISelectorMain\UISelectorMainSize;
use Simflex\Core\Layout\Components\UI\UISelector\UISelectorMain\UISelectorMainStyle;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesTree\Layout as Tree;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarMain\UICalendarMainFormat;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarMain\UICalendarMainMode;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarMain\UICalendarMainSelection;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarMain\Layout as Calendar;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsCode\UIInputsCodeState;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsCode\Layout as CodeInput;
use Simflex\Core\Layout\Components\UI\UIDropdown\UIDropdownMain\Layout as Dropdown;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsLogin\Layout as LoginInput;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsPhone\Layout as PhoneInput;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsPhone\UIInputsPhoneCountry;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsSearch\Layout as SearchInput;
use Simflex\Core\Layout\Components\UI\UIStepper\UIStepperMain\Layout as Stepper;
use Simflex\Core\Layout\Components\UI\UIStepper\UIStepperMain\UIStepperMainStyle;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsHeading\Layout as UITabsHeading;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsHeading\UITabsHeadingSize;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsHeading\UITabsHeadingStyle;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsImage\Layout as UITabsImage;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsImage\UITabsImageSize;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsImage\UITabsImageStyle;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsMarker\Layout as UITabsMarker;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsMarker\UITabsMarkerSize;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsMarker\UITabsMarkerStyle;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsMain\Layout as TextInput;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsMain\UIInputsMainLabelPos;
use Simflex\Core\Layout\Components\UI\UITooltip\UITooltipMain\Layout as Tooltip;
use Simflex\Core\Layout\Components\UI\UITooltip\UITooltipMain\UITooltipMainPosition;
use Simflex\Core\Layout\Components\UI\UITooltip\UITooltipMain\UITooltipMainSide;
use Simflex\Core\Layout\Components\UI\UITooltip\UITooltipMain\UITooltipMainTheme;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;
use Simflex\Core\Layout\Components\UI\UITooltip\UITooltipRich\Layout as UITooltipRich;
use Simflex\Core\Layout\Components\UI\UIButtons\UIButtonsMain\UIButtonsMainState;
use Simflex\Core\Layout\Components\UI\UITabs\UITabsDisabled\Layout as UITabsDisabled;
use Simflex\Core\Layout\Components\UI\UIStepper\UIStepperQuantity\Layout as UIStepperQuantity;
use Simflex\Core\Layout\Components\UI\UIDropdown\UIDropdownInput\Layout as UIDropdownInput;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsPassword\Layout as UIInputsPassword;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsEmail\Layout as UIInputsEmail;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsDate\Layout as UIInputsDate;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsEye\Layout as UIInputsEye;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsCalendar\Layout as UIInputsCalendar;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsFlag\Layout as UIInputsFlag;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsCountry\Layout as UIInputsCountry;
use Simflex\Core\Layout\Components\UI\UIInputs\UIInputsCountryItem\Layout as UIInputsCountryItem;
use Simflex\Core\Layout\Components\UI\UISelector\UISelectorItem\Layout as UISelectorItem;
use Simflex\Core\Layout\Components\UI\UIRange\UIRangeDot\Layout as UIRangeDot;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarDay\Layout as UICalendarDay;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarDay\UICalendarDayState;
use Simflex\Core\Layout\Components\UI\UICalendar\UICalendarItem\Layout as UICalendarItem;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarArrow\Layout as UIScrollbarArrow;
use Simflex\Core\Layout\Components\UI\UIScrollbar\UIScrollbarArrow\UIScrollbarArrowStyle;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesTreeItem\Layout as TreeItem;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesTreeItem\UISwitchesTreeItemExpand;
use Simflex\Core\Layout\Components\UI\UISwitches\UISwitchesTreeItem\UISwitchesTreeItemState;

/**
 * Компоненты UI, добавленные и обновлённые по Figma (страница UI): варианты, которых не было в ядре
 */
class UiFigmaComponentsTest extends Unit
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

    public function testButtonMenuDirection(): void
    {
        $vertical = UIButtonsMenu::drawUIButtonsMenu(text: 'Меню', badge: '3');
        $this->assertStringContainsString('btn-menu-direction_vertical', $vertical);

        $horizontal = UIButtonsMenu::drawUIButtonsMenu(text: 'Меню', badge: '3', direction: UIButtonsMenuDirection::Horizontal);
        $this->assertStringContainsString('btn-menu-direction_horizontal', $horizontal);
        $this->assertStringContainsString('btn-menu__badge', $horizontal);
        $this->assertStringContainsString('btn-menu__text', $horizontal);

        // label=off: только иконка
        $this->assertStringNotContainsString('btn-menu__text', UIButtonsMenu::drawUIButtonsMenu(link: '#', badge: '3'));
    }

    public function testButtonWithIconOnlyUsesCenterIcon(): void
    {
        $html = Button::drawUIButtonsMain(iconLeft: 'plus', size: UIButtonsMainSize::Small, attributes: ['aria-label' => 'Добавить']);

        $this->assertStringContainsString('btn__icon_center', $html);
        $this->assertStringNotContainsString('btn__icon_left', $html);
    }

    public function testStepperAmongShowsCurrentOfTotal(): void
    {
        $html = Stepper::drawUIStepperMain('page', 2, min: 1, max: 8, style: UIStepperMainStyle::Among);

        $this->assertStringContainsString('stepper_style_among', $html);
        $this->assertStringContainsString('data-sf-stepper-counter', $html);
        $this->assertStringContainsString('>2/8<', $html);
        $this->assertStringContainsString('icon-chevron-s-left', $html);
        $this->assertStringContainsString('icon-chevron-s-right', $html);
        // значение для формы остаётся в поле
        $this->assertStringContainsString('name="page"', $html);
        $this->assertStringContainsString('value="2"', $html);

        // у остальных стилей счётчика нет
        $this->assertStringNotContainsString('data-sf-stepper-counter', Stepper::drawUIStepperMain('qty', 1));
    }

    public function testRichTooltip(): void
    {
        $html = UITooltipRich::drawUITooltipRich(
            '<button type="button">Помощь</button>',
            title: 'Заголовок <b>',
            text: 'Пояснение',
            actionText: 'Подробнее',
            actionLink: '/help',
            icon: 'notify-info',
            position: UITooltipMainPosition::Bottom,
            side: UITooltipMainSide::Left,
            theme: UITooltipMainTheme::Dark,
        );

        $this->assertStringContainsString('tooltip_rich', $html);
        $this->assertStringContainsString('tooltip_position_bottom', $html);
        $this->assertStringContainsString('tooltip_side_left', $html);
        $this->assertStringContainsString('tooltip-theme_dark', $html);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertMatchesRegularExpression('/<button aria-describedby="sf-tooltip-\d+" type="button">/', $html);
        // заголовок экранируется, действие — ссылка
        $this->assertStringContainsString('Заголовок &lt;b&gt;', $html);
        $this->assertStringContainsString('<a class="tooltip__action" href="/help">', $html);
        $this->assertStringContainsString('tooltip__icon', $html);

        $plain = UITooltipRich::drawUITooltipRich('<span>i</span>', title: 'Только заголовок');
        $this->assertStringNotContainsString('tooltip__action', $plain);
        $this->assertStringNotContainsString('tooltip__text', $plain);
        $this->assertStringNotContainsString('tooltip__icon', $plain);
    }

    public function testTextInputLabelInside(): void
    {
        $html = TextInput::drawUIInputsMain(
            labelText: 'Имя',
            labelPos: UIInputsMainLabelPos::Inside,
            icon: 'user',
            attributes: ['name' => 'name'],
        );

        $this->assertStringContainsString('text-input-pos_inside', $html);
        // подпись внутри контейнера поля и после input (поднимается по :placeholder-shown)
        $this->assertMatchesRegularExpression('/<input[^>]+placeholder=" "[^>]*>\s*<label class="text-input__label" for=/', $html);
        $this->assertSame(1, substr_count($html, 'text-input__label'));
    }

    public function testLoginAndSearchInputsComposeTextInput(): void
    {
        $login = LoginInput::drawUIInputsLogin(value: 'ivan', error: 'Занято');
        $this->assertStringContainsString('login-input', $login);
        $this->assertStringContainsString('icon-user', $login);
        $this->assertStringContainsString('name="login"', $login);
        $this->assertStringContainsString('autocomplete="username"', $login);
        $this->assertStringContainsString('text-input_error', $login);
        $this->assertStringContainsString('text-input__reset', $login);

        $search = SearchInput::drawUIInputsSearch(name: 'query');
        $this->assertStringContainsString('search-input', $search);
        $this->assertStringContainsString('icon-search', $search);
        $this->assertStringContainsString('name="query"', $search);
        $this->assertStringContainsString('role="searchbox"', $search);
        $this->assertStringContainsString('placeholder="Поиск"', $search);
    }

    public function testCalendarSelectionAndFormat(): void
    {
        $default = Calendar::drawUICalendarMain(value: '2026-11-19');
        $this->assertStringContainsString('data-selection="single"', $default);
        $this->assertStringContainsString('data-format="24h"', $default);

        $range = Calendar::drawUICalendarMain(
            value: '2026-11-17/2026-11-21',
            selection: UICalendarMainSelection::Range,
            format: UICalendarMainFormat::H12,
            mode: UICalendarMainMode::DateTime,
        );
        $this->assertStringContainsString('data-selection="range"', $range);
        $this->assertStringContainsString('data-format="12h"', $range);
        $this->assertStringContainsString('data-value="2026-11-17/2026-11-21"', $range);
    }

    public function testDropdownScrollCanBeDisabled(): void
    {
        $options = ['a' => 'A', 'b' => 'B'];

        $this->assertStringNotContainsString('dropdown_scroll_off', Dropdown::drawUIDropdownMainSelect('x', $options));
        $this->assertStringContainsString('dropdown_scroll_off', Dropdown::drawUIDropdownMainSelect('x', $options, scroll: false));
    }

    public function testPhoneInputCountryAndMask(): void
    {
        $html = PhoneInput::drawUIInputsPhone(name: 'tel', value: '+375291234567');

        // страна определяется по коду в номере, номер форматируется по маске, в форму уходит полный номер
        $this->assertStringContainsString('phone-flag_by', $html);
        $this->assertStringContainsString('value="(29) 123-45-67"', $html);
        $this->assertStringContainsString('name="tel" value="375291234567"', $html);
        $this->assertStringContainsString('placeholder="(__) ___-__-__"', $html);
        $this->assertStringContainsString('autocomplete="tel-national"', $html);
        $this->assertSame(count(UIInputsPhoneCountry::cases()), substr_count($html, 'role="option"'));
        $this->assertStringContainsString('aria-label="Страна: Беларусь +375"', $html);

        $empty = PhoneInput::drawUIInputsPhone(country: UIInputsPhoneCountry::Ge, countries: [UIInputsPhoneCountry::Ru, UIInputsPhoneCountry::Am]);
        // страны нет в списке — берётся первая
        $this->assertStringContainsString('phone-flag_ru', $empty);
        $this->assertStringContainsString('value=""', $empty);

        $this->assertSame('(916) 123-45-67', UIInputsPhoneCountry::Ru->format('9161234567999'));
        $this->assertSame('(91', UIInputsPhoneCountry::Ru->format('91'));

        $disabled = PhoneInput::drawUIInputsPhone(value: '79161234567', attributes: ['disabled' => 'disabled']);
        $this->assertStringContainsString('phone-input_disabled', $disabled);
    }

    public function testTabMarker(): void
    {
        $html = UITabsMarker::drawUITabsMarker(
            text: 'Курьер',
            description: 'Завтра',
            icon: 'check',
            badge: '3',
            iconRight: 'chevron-m-down',
            style: UITabsMarkerStyle::Outline,
            size: UITabsMarkerSize::Large,
            attributes: ['role' => 'tab'],
            active: true,
        );

        $this->assertStringContainsString('tab-marker-style_outline', $html);
        $this->assertStringContainsString('tab-marker-size_l', $html);
        $this->assertStringContainsString('aria-selected="true"', $html);
        $this->assertStringContainsString('tab-marker__description', $html);
        $this->assertStringContainsString('tab-marker__badge', $html);
        $this->assertStringContainsString('tab-marker__chevron', $html);

        $link = UITabsMarker::drawUITabsMarker(text: 'Ссылка', link: '/x', slot: '<b>Pro</b>', active: true, disabled: true);
        $this->assertStringStartsWith('<a ', trim($link));
        $this->assertStringContainsString('aria-current="page"', $link);
        $this->assertStringNotContainsString('href=', $link);
        $this->assertStringContainsString('tab-marker__slot_custom', $link);
        $this->assertStringNotContainsString('tab-marker__description', $link);
    }

    public function testTabImage(): void
    {
        $html = UITabsImage::drawUITabsImage(
            text: 'Диваны',
            description: '124 товара',
            image: '/assets/default/images/brand/logo.svg',
            imageAlt: 'Диван',
            size: UITabsImageSize::ExtraLarge,
            style: UITabsImageStyle::Secondary,
        );

        $this->assertStringContainsString('tab-image-size_xl', $html);
        $this->assertStringContainsString('tab-image-style_secondary', $html);
        $this->assertStringContainsString('src="/assets/default/images/brand/logo.svg"', $html);
        $this->assertStringContainsString('alt="Диван"', $html);
        // нет файла - заглушка темы
        $missing = UITabsImage::drawUITabsImage(text: 'Диваны', image: '/uf/no-such-file.jpg', imageAlt: 'Диван');
        $this->assertStringContainsString('placeholder-img_missing', $missing);

        $stub = UITabsImage::drawUITabsImage(text: 'Иконка', icon: 'home');
        $this->assertStringContainsString('tab-image__img_empty', $stub);
        $this->assertStringContainsString('icon-home', $stub);
        $this->assertStringNotContainsString('<img', $stub);
    }

    public function testTabHeading(): void
    {
        $html = UITabsHeading::drawUITabsHeading(
            text: 'Отзывы',
            badge: '24',
            style: UITabsHeadingStyle::Filled,
            size: UITabsHeadingSize::Small,
            attributes: ['role' => 'tab'],
        );

        $this->assertStringContainsString('tab-heading-style_filled', $html);
        $this->assertStringContainsString('tab-heading-size_s', $html);
        $this->assertStringContainsString('aria-selected="false"', $html);
        $this->assertStringContainsString('<span class="tab-heading__badge">24</span>', $html);
        $this->assertStringNotContainsString('tab-heading__badge', UITabsHeading::drawUITabsHeading(text: 'Описание'));
    }

    public function testButtonSocial(): void
    {
        $link = UIButtonsSocial::drawUIButtonsSocial('Мы в Telegram', 'https://t.me/x', style: UIButtonsSocialStyle::Telegram);
        $this->assertStringContainsString('<a ', $link);
        $this->assertStringContainsString('btn-social', $link);
        $this->assertStringContainsString('social-telegram', $link);

        $button = UIButtonsSocial::drawUIButtonsSocial('Поделиться', type: UIButtonsSocialType::Square);
        $this->assertStringContainsString('<button', $button);
        $this->assertStringNotContainsString('social-telegram', $button);
    }

    public function testButtonFeedback(): void
    {
        $html = UIButtonsFeedback::drawUIButtonsFeedback(count: 12, active: true);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('aria-label="Нравится"', $html);
        $this->assertStringContainsString('<span class="btn-feedback__count">12</span>', $html);

        $dislike = UIButtonsFeedback::drawUIButtonsFeedback(UIButtonsFeedbackType::Dislike);
        $this->assertStringContainsString('aria-pressed="false"', $dislike);
        $this->assertStringContainsString('aria-label="Не нравится"', $dislike);
        $this->assertStringNotContainsString('btn-feedback__count', $dislike);
    }

    public function testRadioColor(): void
    {
        $html = RadioColor::drawUISwitchesRadioColor('color', 'red', 'Красный', UISwitchesRadioColorValue::Red, checked: true);
        $this->assertStringContainsString('type="radio"', $html);
        $this->assertStringContainsString('name="color"', $html);
        $this->assertStringContainsString('checked', $html);
        $this->assertStringContainsString('Красный', $html);
    }

    public function testLoaders(): void
    {
        $this->assertStringContainsString('loader_static', LoaderIcon::drawUILoadersMain(animation: false));
        $this->assertStringNotContainsString('loader_static', LoaderIcon::drawUILoadersMain());

        $this->assertStringContainsString('loader-dots', UILoadersDots::drawUILoadersDots());
        $this->assertStringContainsString('Ищем', UILoadersInline::drawUILoadersInline('Ищем'));

        $overlay = UILoadersOverlay::drawUILoadersOverlay('<p>Блок</p>', active: true);
        $this->assertStringContainsString('loader-overlay_active', $overlay);
        $this->assertStringContainsString('aria-busy', $overlay);
        $this->assertStringContainsString('<p>Блок</p>', $overlay);
        $this->assertStringNotContainsString('loader-overlay_active', UILoadersOverlay::drawUILoadersOverlay('x', active: false));
    }

    public function testSkeleton(): void
    {
        $circle = Skeleton::drawUILoadersSkeleton(UILoadersSkeletonShape::Circle, width: '50%');
        $this->assertStringContainsString('skeleton_shape_circle', $circle);
        $this->assertStringContainsString('aria-hidden="true"', $circle);
        $this->assertStringNotContainsString('width:', $circle);

        $this->assertStringContainsString('style="width:50%"', Skeleton::drawUILoadersSkeleton(width: '50%'));
        $this->assertStringContainsString('skeleton_static', Skeleton::drawUILoadersSkeleton(animation: false));
        $this->assertStringContainsString('skeleton_shape_rect', SkeletonCard::drawUILoadersSkeletonCard());
    }

    public function testProgress(): void
    {
        $bar = Progress::drawUILoadersProgress(150);
        $this->assertStringContainsString('aria-valuenow="100"', $bar);
        $this->assertStringContainsString('width:100%', $bar);
        $this->assertStringContainsString('aria-valuenow="0"', Progress::drawUILoadersProgress(-5));

        $indeterminate = Progress::drawUILoadersProgress(type: UILoadersProgressType::Indeterminate, animation: false);
        $this->assertStringContainsString('progress_indeterminate', $indeterminate);
        $this->assertStringContainsString('progress_static', $indeterminate);
        $this->assertStringNotContainsString('aria-valuenow', $indeterminate);

        $label = ProgressLabel::drawUILoadersProgressLabel(40, 'report.pdf');
        $this->assertStringContainsString('40%', $label);
        $this->assertStringContainsString('report.pdf', $label);

        $ring = Ring::drawUILoadersRing(75);
        $this->assertStringContainsString('stroke-dasharray="75 100"', $ring);
        $this->assertStringNotContainsString('progress-ring__value', Ring::drawUILoadersRing(75, showValue: false));

        $steps = Steps::drawUILoadersSteps(9, 7, true);
        $this->assertStringContainsString('aria-valuetext="Шаг 5 из 5"', $steps);
        $this->assertSame(5, preg_match_all('/class="progress-steps__segment[ "]/', $steps));
        $this->assertSame(3, substr_count(Steps::drawUILoadersSteps(1, 3), 'progress-steps__segment_done'));
    }

    public function testSelector(): void
    {
        $html = Selector::drawUISelectorMain(
            [['text' => 'Выкл', 'disabled' => true], ['text' => 'День', 'badge' => '-20%'], ['text' => 'Неделя', 'value' => 'week']],
            UISelectorMainStyle::Primary,
            UISelectorMainSize::Small,
            fill: true,
            name: 'period',
        );
        // выбранного нет — выбирается первый доступный сегмент
        $this->assertSame(1, substr_count($html, 'selector-item_active'));
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertSame(2, substr_count($html, 'aria-pressed="false"'));
        $this->assertStringContainsString('selector-width_fill', $html);
        $this->assertStringContainsString('selector-style_primary', $html);
        $this->assertStringContainsString('data-value="week"', $html);
        $this->assertStringContainsString('selector-item__badge">-20%', $html);
        $this->assertMatchesRegularExpression('/<input type="hidden" class="selector__input" name="period" value="День">/u', $html);

        $this->assertStringNotContainsString('selector__input', Selector::drawUISelectorMain([['text' => 'A']]));
    }

    public function testTreeDerivesParentState(): void
    {
        $tree = static fn(array $children) => Tree::drawUISwitchesTree([
            ['label' => 'Родитель', 'count' => 7, 'expanded' => true, 'children' => $children],
        ], name: 'cat');

        $partial = $tree([['label' => 'Один', 'checked' => true], ['label' => 'Два']]);
        $this->assertStringContainsString('data-indeterminate="1"', $partial);
        $this->assertStringContainsString('name="cat[]"', $partial);
        $this->assertStringContainsString('tree-item__count">7', $partial);
        $this->assertStringContainsString('aria-expanded="true"', $partial);

        $all = $tree([['label' => 'Один', 'checked' => true], ['label' => 'Два', 'checked' => true]]);
        $this->assertStringNotContainsString('data-indeterminate', $all);
        $this->assertSame(3, substr_count($all, 'checked="checked"'));

        $none = $tree([['label' => 'Один'], ['label' => 'Два', 'disabled' => true]]);
        $this->assertStringNotContainsString('checked="checked"', $none);
        $this->assertStringContainsString('tree-item_disabled', $none);
        $this->assertStringContainsString(' hidden', Tree::drawUISwitchesTree([['label' => 'A', 'children' => [['label' => 'B']]]]));
    }

    public function testRange(): void
    {
        $html = Range::drawUIRangeMain(0, 100, 150, -20, 5, name: 'price', labels: true, marks: true);
        // значения ограничены шкалой, «от» не больше «до»
        $this->assertStringContainsString('aria-valuenow="0"', $html);
        $this->assertStringContainsString('aria-valuenow="100"', $html);
        $this->assertStringContainsString('name="price_from"', $html);
        $this->assertStringContainsString('name="price_to"', $html);
        $this->assertSame(2, substr_count($html, 'role="slider"'));
        $this->assertSame(5, substr_count($html, 'class="range__mark"'));
        $this->assertStringContainsString('range__labels', $html);

        $single = Range::drawUIRangeMain(0, 200, 50, type: UIRangeMainType::Single, width: UIRangeMainWidth::Fill, name: 'size');
        $this->assertSame(1, substr_count($single, 'role="slider"'));
        $this->assertStringContainsString('range-width_fill', $single);
        $this->assertStringContainsString('name="size"', $single);
        $this->assertStringContainsString('left:25%', $single);

        $hidden = Range::drawUIRangeMain(inputs: false, disabled: true, name: 'p');
        $this->assertStringNotContainsString('range__inputs', $hidden);
        $this->assertStringContainsString('<input type="hidden" name="p_from"', $hidden);
        $this->assertStringContainsString('range_disabled', $hidden);
        $this->assertStringContainsString('aria-disabled="true"', $hidden);
    }

    public function testScrollbar(): void
    {
        $html = Scrollbar::drawUIScrollbarMain(
            '<p>Текст</p>',
            UIScrollbarMainStyle::Overlay,
            UIScrollbarMainDirection::Horizontal,
            UIScrollbarMainSize::Large,
            arrows: true,
            height: '120px',
            label: 'Список',
        );
        $this->assertStringContainsString('scrollbar-style_overlay', $html);
        $this->assertStringContainsString('scrollbar_horizontal', $html);
        $this->assertStringContainsString('scrollbar-size_l', $html);
        $this->assertStringContainsString('style="height:120px"', $html);
        $this->assertStringContainsString('role="region" aria-label="Список"', $html);
        $this->assertSame(2, substr_count($html, 'data-scrollbar-step'));
        $this->assertStringContainsString('<p>Текст</p>', $html);

        $plain = Scrollbar::drawUIScrollbarMain('x');
        $this->assertStringNotContainsString('data-scrollbar-step', $plain);
        $this->assertStringContainsString('scrollbar_vertical', $plain);
    }

    public function testCodeInput(): void
    {
        $html = CodeInput::drawUIInputsCode(name: 'otp', length: 5, value: '12-3');

        $this->assertSame(5, substr_count($html, 'class="code-input__digit"'));
        $this->assertStringContainsString('name="otp" value="123"', $html);
        $this->assertStringContainsString('autocomplete="one-time-code"', $html);
        // сообщение скрыто, пока состояние обычное
        $this->assertMatchesRegularExpression('/<p class="code-input__message"[^>]* hidden>/', $html);

        // длина ограничена 4–6 цифрами
        $this->assertSame(6, substr_count(CodeInput::drawUIInputsCode(length: 12), 'class="code-input__digit"'));
        $this->assertSame(4, substr_count(CodeInput::drawUIInputsCode(length: 1), 'class="code-input__digit"'));

        $error = CodeInput::drawUIInputsCode(state: UIInputsCodeState::Error, message: 'Неверный <код>');
        $this->assertStringContainsString('code-input_state_error', $error);
        $this->assertStringContainsString('aria-invalid="true"', $error);
        $this->assertStringContainsString('Неверный &lt;код&gt;', $error);
        $this->assertDoesNotMatchRegularExpression('/<p class="code-input__message"[^>]* hidden>/', $error);
    }

    public function testSplitSetsAreSeparateComponents(): void
    {
        $this->assertStringContainsString('btn-state_success', Button::drawUIButtonsMain(text: 'Готово', state: UIButtonsMainState::Success));
        $disabled = Button::drawUIButtonsMain(text: 'Нельзя', disabled: true);
        $this->assertStringContainsString(' disabled', $disabled);
        $this->assertStringNotContainsString('btn-state_', $disabled);
        $this->assertStringNotContainsString('btn-state_', Button::drawUIButtonsMain(text: 'Основная'));

        $this->assertStringContainsString(' disabled', UITabsDisabled::drawUITabsDisabled('Раздел'));
        $this->assertStringContainsString('value="1"', UIStepperQuantity::drawUIStepperQuantity(value: 0, stock: 3));
        $this->assertStringContainsString('value="3"', UIStepperQuantity::drawUIStepperQuantity(value: 9, stock: 3));
        $this->assertStringContainsString('name="color"', UIDropdownInput::drawUIDropdownInput('color', ['red' => 'Красный']));
        $this->assertStringContainsString('type="password"', UIInputsPassword::drawUIInputsPassword());
        $this->assertStringContainsString('type="email"', UIInputsEmail::drawUIInputsEmail());
        $this->assertStringContainsString('data-sf-date="date"', UIInputsDate::drawUIInputsDate());
        $this->assertStringContainsString('aria-pressed="true"', UIInputsEye::drawUIInputsEye(active: true));
        $this->assertGreaterThan(
            substr_count(UIInputsCalendar::drawUIInputsCalendar(open: false), 'data-sf-calendar='),
            substr_count(UIInputsCalendar::drawUIInputsCalendar(), 'data-sf-calendar=')
        );
    }

    public function testPartsRenderWithParentClasses(): void
    {
        $this->assertStringContainsString('phone-flag_kz', UIInputsFlag::drawUIInputsFlag(UIInputsPhoneCountry::Kz));
        $this->assertStringContainsString('+7', UIInputsCountryItem::drawUIInputsCountryItem(UIInputsPhoneCountry::Ru, true));
        $this->assertStringContainsString('phone-input__panel', UIInputsCountry::drawUIInputsCountry(UIInputsPhoneCountry::Ru, open: true));
        $this->assertStringNotContainsString('phone-input__panel', UIInputsCountry::drawUIInputsCountry());
        $this->assertStringContainsString('selector-item_active', UISelectorItem::drawUISelectorItem('Месяц', active: true));
        $this->assertStringContainsString('aria-valuenow="30"', UIRangeDot::drawUIRangeDot(30));
        $this->assertStringContainsString('calendar__day_range-start', UICalendarDay::drawUICalendarDay(3, UICalendarDayState::RangeStart));
        $this->assertStringContainsString('aria-current="date"', UICalendarDay::drawUICalendarDay(3, UICalendarDayState::Today));
        $this->assertStringContainsString('calendar__item_current', UICalendarItem::drawUICalendarItem('Март', current: true));
        $this->assertStringContainsString('chevron-s-left', UIScrollbarArrow::drawUIScrollbarArrow(UIScrollbarArrowStyle::Left));
        $item = TreeItem::drawUISwitchesTreeItem('Категория', '5', 1, UISwitchesTreeItemExpand::Collapsed, UISwitchesTreeItemState::Partial);
        $this->assertStringContainsString('data-indeterminate', $item);
        $this->assertStringContainsString('tree-item__count', $item);
    }
}
