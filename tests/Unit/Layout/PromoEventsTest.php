<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Promo\Events\EventFeed\EventFeedState;
use Simflex\Core\Layout\Components\Promo\Events\EventFeed\Layout as EventFeed;
use Simflex\Core\System\Container;

/**
 * Отрисовка Promo/Events (feed)
 */
class PromoEventsTest extends Unit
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

    public function testFeedDefault(): void
    {
        $html = EventFeed::drawEventFeed(content: '<ul>list</ul>');
        $this->assertStringContainsString('event-feed-state_default', $html);
        $this->assertStringContainsString('role="region"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('<ul>list</ul>', $html);
        $this->assertMatchesRegularExpression('~data-event-feed-error[^>]*hidden~', $html);
        $this->assertStringContainsString('Не удалось загрузить', $html);
        $this->assertStringContainsString('data-event-feed-retry', $html);
    }

    public function testFeedError(): void
    {
        $html = EventFeed::drawEventFeed(content: 'x', errorTitle: 'Сбой<', state: EventFeedState::Error);
        $this->assertStringContainsString('event-feed-state_error', $html);
        $this->assertStringContainsString('Сбой&lt;', $html);
        $this->assertMatchesRegularExpression('~data-event-feed-content[^>]*hidden~', $html);
        $this->assertDoesNotMatchRegularExpression('~data-event-feed-error[^>]*hidden~', $html);
    }
}
