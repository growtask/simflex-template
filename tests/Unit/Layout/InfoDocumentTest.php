<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Info\Docs\InfoMeta\InfoMetaState;
use Simflex\Core\Layout\Components\Info\Docs\InfoMeta\Layout as Meta;
use Simflex\Core\Layout\Components\Info\Docs\InfoRequisites\Layout as Requisites;
use Simflex\Core\Layout\Components\Info\Docs\InfoUpdate\Layout as Update;
use Simflex\Core\System\Container;

/**
 * Отрисовка частей документа Info/Docs: InfoMeta, InfoUpdate, InfoRequisites
 */
class InfoDocumentTest extends Unit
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

    public function testMetaCurrent(): void
    {
        $html = Meta::drawInfoMeta(version: '1.9', updated: '<b>', pdfLink: '/a.pdf', progressTarget: '#doc');

        $this->assertSame(2, substr_count($html, 'info-meta__fact"'));
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringContainsString('href="/a.pdf"', $html);
        $this->assertStringContainsString('aria-label="Печать"', $html);
        $this->assertStringContainsString('data-navigation-progress="#doc"', $html);
        $this->assertStringContainsString('navigation-progress_fixed', $html);
        $this->assertStringNotContainsString('notice', $html);
    }

    public function testMetaArchiveWithoutActions(): void
    {
        $html = Meta::drawInfoMeta(print: false, state: InfoMetaState::Archive, currentLink: '/now', progress: false);

        $this->assertStringContainsString('notice_style_alert', $html);
        $this->assertStringContainsString('href="/now"', $html);
        $this->assertStringNotContainsString('info-meta__actions', $html);
        $this->assertStringNotContainsString('info-meta__facts', $html);
        $this->assertStringNotContainsString('navigation-progress', $html);
    }

    public function testUpdate(): void
    {
        $html = Update::drawInfoUpdate(title: 'Новая версия', changesLink: '/changes', acceptText: '<i>');

        $this->assertStringContainsString('info-update', $html);
        $this->assertStringContainsString('href="/changes"', $html);
        $this->assertStringContainsString('data-info-update-accept', $html);
        $this->assertStringContainsString('&lt;i&gt;', $html);
        $this->assertStringContainsString('aria-label="Закрыть"', $html);
        $this->assertStringNotContainsString('info-update__changes', Update::drawInfoUpdate('Новая версия'));
        $this->assertSame('', Update::drawInfoUpdate(' '));
    }

    public function testRequisites(): void
    {
        $rows = [['label' => 'ИНН', 'value' => ' 77"1 '], ['label' => 'КПП', 'value' => '2'], ['label' => 'Пусто']];
        $html = Requisites::drawInfoRequisites($rows);

        $this->assertSame(2, substr_count($html, 'info-requisites__row'));
        $this->assertSame(1, substr_count($html, 'class="separator'));
        $this->assertStringContainsString('data-info-copy="77&quot;1"', $html);
        $this->assertStringContainsString('aria-label="Скопировать: ИНН"', $html);
        $this->assertStringNotContainsString('data-info-copy', Requisites::drawInfoRequisites($rows, copy: false));
        $this->assertSame('', Requisites::drawInfoRequisites([]));
    }
}
