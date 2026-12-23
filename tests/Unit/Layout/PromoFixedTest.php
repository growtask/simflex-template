<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedCta\Layout as PromoFixedCta;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedEvent\PromoFixedEventKind;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedEvent\PromoFixedEventTheme;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedEvent\Layout as PromoFixedEvent;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedPanel\PromoFixedPanelState;
use Simflex\Core\Layout\Components\Promo\PromoFixed\PromoFixedPanel\Layout as PromoFixedPanel;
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
        foreach (PromoFixedEventKind::cases() as $kind) {
            $html = PromoFixedEvent::drawPromoFixedEvent(title: 'T <b>', time: 'Сегодня', kind: $kind);
            $this->assertStringContainsString("fixed-event-kind_{$kind->value}", $html);
            $this->assertStringContainsString($kind->getLabel(), $html);
        }
        $html = PromoFixedEvent::drawPromoFixedEvent(title: 'T <b>', text: 'x "y"');
        $this->assertStringContainsString('T &lt;b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    public function testEventEmptyTitleAndActionsLimit(): void
    {
        $this->assertSame('', PromoFixedEvent::drawPromoFixedEvent(title: ' '));
        $html = PromoFixedEvent::drawPromoFixedEvent(
            title: 'T',
            actions: [['text' => 'A', 'link' => '/a'], ['text' => 'B'], ['text' => 'C'], ['text' => '']],
            unread: false,
            close: false,
            theme: PromoFixedEventTheme::Dark
        );
        $this->assertSame(2, preg_match_all('/class="[^"]*fixed-event__action\b/', $html));
        $this->assertStringNotContainsString('>C<', $html);
        $this->assertStringNotContainsString('fixed-event__unread', $html);
        $this->assertStringNotContainsString('data-fixed-event-close', $html);
        $this->assertStringContainsString('fixed-event-theme_dark', $html);
    }

    public function testEventUnreadAndId(): void
    {
        $html = PromoFixedEvent::drawPromoFixedEvent(title: 'T', id: 'n1');
        $this->assertStringContainsString('data-event-id="n1"', $html);
        $this->assertStringContainsString('data-unread', $html);
        $this->assertStringContainsString('data-fixed-event-close', $html);
    }

    public function testCtaLinkAndButton(): void
    {
        $this->assertSame('', PromoFixedCta::drawPromoFixedCta(text: ''));
        $link = PromoFixedCta::drawPromoFixedCta(text: 'Прайс', link: '/price');
        $this->assertStringContainsString('<a ', $link);
        $this->assertStringContainsString('href="/price"', $link);
        $button = PromoFixedCta::drawPromoFixedCta(text: 'Связаться');
        $this->assertStringContainsString('<button ', $button);
        $this->assertStringContainsString('type="button"', $button);
    }

    public function testPanelStates(): void
    {
        $content = PromoFixedEvent::drawPromoFixedEvent(title: 'Событие');
        $filters = [['key' => 'all', 'text' => 'Все'], ['key' => 'news', 'text' => 'Новости']];
        $closed = PromoFixedPanel::drawPromoFixedPanel(state: PromoFixedPanelState::Closed, content: $content, filters: $filters, counter: 5);
        $this->assertStringContainsString('fixed-panel-state_closed', $closed);
        $this->assertStringContainsString('data-fixed-panel-open', $closed);
        $this->assertStringContainsString('>5<', $closed);

        $open = PromoFixedPanel::drawPromoFixedPanel(state: PromoFixedPanelState::Open, content: $content, filters: $filters, ctas: [['text' => 'Прайс', 'link' => '/p']]);
        $this->assertStringContainsString('fixed-panel_open', $open);
        $this->assertStringContainsString('aria-pressed="true"', $open);
        $this->assertStringContainsString('data-fixed-panel-filter="news"', $open);
        $this->assertStringContainsString('fixed-cta', $open);
        $this->assertStringContainsString('Событие', $open);

        $empty = PromoFixedPanel::drawPromoFixedPanel(state: PromoFixedPanelState::Empty, content: $content);
        $this->assertStringContainsString('Событий пока нет', $empty);
        $this->assertStringNotContainsString('Событие<', $empty);

        $loading = PromoFixedPanel::drawPromoFixedPanel(state: PromoFixedPanelState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $loading);
        $this->assertStringContainsString('skeleton', $loading);

        $error = PromoFixedPanel::drawPromoFixedPanel(state: PromoFixedPanelState::Error);
        $this->assertStringContainsString('Не удалось загрузить', $error);
        $this->assertStringContainsString('data-fixed-panel-retry', $error);
    }

    public function testPanelInline(): void
    {
        $this->assertStringContainsString('fixed-panel_inline', PromoFixedPanel::drawPromoFixedPanel(inline: true));
        $this->assertStringNotContainsString('fixed-panel_inline', PromoFixedPanel::drawPromoFixedPanel());
    }
}
