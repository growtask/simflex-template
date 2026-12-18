<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedCta\Layout as FixedCta;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedEvent\FixedEventKind;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedEvent\FixedEventTheme;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedEvent\Layout as FixedEvent;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedPanel\FixedPanelState;
use Simflex\Core\Layout\Components\Promo\Fixed\FixedPanel\Layout as FixedPanel;
use Simflex\Core\System\Container;

/**
 * Отрисовка Promo/Fixed (event, cta, panel)
 */
class PromoFixedTest extends Unit
{
    private mixed $config = null;

    protected function _before(): void
    {
        $this->config = Container::get('config');
        Container::set('config', (object)['theme' => 'default']);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
    }

    public function testEventKindsAndEscaping(): void
    {
        foreach (FixedEventKind::cases() as $kind) {
            $html = FixedEvent::drawFixedEvent(title: 'T <b>', time: 'Сегодня', kind: $kind);
            $this->assertStringContainsString("fixed-event-kind_{$kind->value}", $html);
            $this->assertStringContainsString($kind->getLabel(), $html);
        }
        $html = FixedEvent::drawFixedEvent(title: 'T <b>', text: 'x "y"');
        $this->assertStringContainsString('T &lt;b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    public function testEventEmptyTitleAndActionsLimit(): void
    {
        $this->assertSame('', FixedEvent::drawFixedEvent(title: ' '));
        $html = FixedEvent::drawFixedEvent(
            title: 'T',
            actions: [['text' => 'A', 'link' => '/a'], ['text' => 'B'], ['text' => 'C'], ['text' => '']],
            unread: false,
            close: false,
            theme: FixedEventTheme::Dark
        );
        $this->assertSame(2, preg_match_all('/class="[^"]*fixed-event__action\b/', $html));
        $this->assertStringNotContainsString('>C<', $html);
        $this->assertStringNotContainsString('fixed-event__unread', $html);
        $this->assertStringNotContainsString('data-fixed-event-close', $html);
        $this->assertStringContainsString('fixed-event-theme_dark', $html);
    }

    public function testEventUnreadAndId(): void
    {
        $html = FixedEvent::drawFixedEvent(title: 'T', id: 'n1');
        $this->assertStringContainsString('data-event-id="n1"', $html);
        $this->assertStringContainsString('data-unread', $html);
        $this->assertStringContainsString('data-fixed-event-close', $html);
    }

    public function testCtaLinkAndButton(): void
    {
        $this->assertSame('', FixedCta::drawFixedCta(text: ''));
        $link = FixedCta::drawFixedCta(text: 'Прайс', link: '/price');
        $this->assertStringContainsString('<a ', $link);
        $this->assertStringContainsString('href="/price"', $link);
        $button = FixedCta::drawFixedCta(text: 'Связаться');
        $this->assertStringContainsString('<button ', $button);
        $this->assertStringContainsString('type="button"', $button);
    }

    public function testPanelStates(): void
    {
        $content = FixedEvent::drawFixedEvent(title: 'Событие');
        $filters = [['key' => 'all', 'text' => 'Все'], ['key' => 'news', 'text' => 'Новости']];
        $closed = FixedPanel::drawFixedPanel(state: FixedPanelState::Closed, content: $content, filters: $filters, counter: 5);
        $this->assertStringContainsString('fixed-panel-state_closed', $closed);
        $this->assertStringContainsString('data-fixed-panel-open', $closed);
        $this->assertStringContainsString('>5<', $closed);

        $open = FixedPanel::drawFixedPanel(state: FixedPanelState::Open, content: $content, filters: $filters, ctas: [['text' => 'Прайс', 'link' => '/p']]);
        $this->assertStringContainsString('fixed-panel_open', $open);
        $this->assertStringContainsString('aria-pressed="true"', $open);
        $this->assertStringContainsString('data-fixed-panel-filter="news"', $open);
        $this->assertStringContainsString('fixed-cta', $open);
        $this->assertStringContainsString('Событие', $open);

        $empty = FixedPanel::drawFixedPanel(state: FixedPanelState::Empty, content: $content);
        $this->assertStringContainsString('Событий пока нет', $empty);
        $this->assertStringNotContainsString('Событие<', $empty);

        $loading = FixedPanel::drawFixedPanel(state: FixedPanelState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $loading);
        $this->assertStringContainsString('skeleton', $loading);

        $error = FixedPanel::drawFixedPanel(state: FixedPanelState::Error);
        $this->assertStringContainsString('Не удалось загрузить', $error);
        $this->assertStringContainsString('data-fixed-panel-retry', $error);
    }

    public function testPanelInline(): void
    {
        $this->assertStringContainsString('fixed-panel_inline', FixedPanel::drawFixedPanel(inline: true));
        $this->assertStringNotContainsString('fixed-panel_inline', FixedPanel::drawFixedPanel());
    }
}
