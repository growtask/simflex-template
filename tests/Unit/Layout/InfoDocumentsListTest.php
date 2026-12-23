<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Info\InfoDocs\InfoDocsStatus\InfoDocsStatusStyle;
use Simflex\Core\Layout\Components\Info\InfoDocs\InfoDocsStatus\InfoDocsStatusTheme;
use Simflex\Core\Layout\Components\Info\InfoDocs\InfoDocsStatus\Layout as InfoDocsStatus;
use Simflex\Core\Layout\Components\Info\InfoLegal\InfoLegalCard\InfoLegalCardTheme;
use Simflex\Core\Layout\Components\Info\InfoLegal\InfoLegalCard\Layout as InfoLegalCard;
use Simflex\Core\System\Container;

/**
 * Отрисовка Info/InfoLegal/InfoLegalCard и Info/InfoDocs/InfoDocsStatus: разметка, темы, доступность
 */
class InfoDocumentsListTest extends Unit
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

    public function testCardIsOneEscapedLink(): void
    {
        $html = InfoLegalCard::drawInfoLegalCard(
            title: 'Оферта <i>',
            href: '/offer?a=1&b=2',
            description: 'Коротко',
            date: 'Обновлено 12 окт 2025',
            theme: InfoLegalCardTheme::Dark,
            attributes: ['target' => '_blank']
        );

        $this->assertStringStartsWith('<a ', ltrim($html));
        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringContainsString('info-legal-card-theme_dark', $html);
        $this->assertStringContainsString('href="/offer?a=1&amp;b=2"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('Оферта &lt;i&gt;', $html);
        $this->assertStringContainsString('info-legal-card__description', $html);
        $this->assertStringContainsString('info-legal-card__date', $html);
        $this->assertStringContainsString('#icon-file-check', $html);
    }

    public function testCardWithoutExtrasAndEmpty(): void
    {
        $html = InfoLegalCard::drawInfoLegalCard(title: 'Оферта', href: '/offer');

        $this->assertStringNotContainsString('info-legal-card__description', $html);
        $this->assertStringNotContainsString('info-legal-card__date', $html);
        $this->assertSame('', InfoLegalCard::drawInfoLegalCard(title: ' ', href: '/offer'));
        $this->assertSame('', InfoLegalCard::drawInfoLegalCard(title: 'Оферта', href: ''));
    }

    public function testStatusEmpty(): void
    {
        $html = InfoDocsStatus::drawInfoDocsStatus(theme: InfoDocsStatusTheme::Dark);

        $this->assertStringContainsString('info-status', $html);
        $this->assertStringContainsString('states-empty', $html);
        $this->assertStringContainsString('marker-gray', $html);
        $this->assertStringContainsString('#icon-file-search', $html);
        $this->assertStringContainsString('Документов пока нет', $html);
        $this->assertStringNotContainsString('states__button', $html);
    }

    public function testStatusErrorHasOneRetryButton(): void
    {
        $html = InfoDocsStatus::drawInfoDocsStatus(style: InfoDocsStatusStyle::Error);

        $this->assertStringContainsString('states-error', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertSame(1, substr_count($html, 'data-info-retry'));
        $this->assertStringNotContainsString('Главная', $html);
    }
}
