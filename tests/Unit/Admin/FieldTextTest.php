<?php

declare(strict_types=1);

namespace Tests\Unit\Admin;

use Codeception\Test\Unit;
use Simflex\Core\Admin\Fields\FieldText;

class FieldTextTest extends Unit
{
    private const POSTED = '<h2>Заголовок</h2><blockquote class="ted-callout"><p>Совет</p></blockquote>'
        . '<p style="color: red">Текст</p>';

    public function testMiniCleansUnsupportedBlocksAndKeepsTheirText(): void
    {
        $field = $this->field(['editor_mini' => 1]);
        $result = $field->getPOST();

        self::assertSame('mini', $field->getEditorPreset());
        self::assertStringContainsString('<h2>Заголовок</h2>', $result);
        self::assertStringContainsString('Совет', $result);
        self::assertStringNotContainsString('ted-callout', $result);
        self::assertStringNotContainsString('style=', $result);
    }

    public function testReadonlyPresetKeepsSupportedBlocksAndCleansHtml(): void
    {
        $field = $this->field(['editor_mini' => 1, 'readonly' => 1]);
        $result = $field->getPOST();

        self::assertSame('readonly', $field->getEditorPreset());
        self::assertStringContainsString('ted-callout', $result);
        self::assertStringNotContainsString('style=', $result);
    }

    private function field(array $params): FieldText
    {
        $field = new FieldText(['name' => 'text', 'label' => 'Текст', 'table' => 'content', 'params' => ['main' => $params]]);
        $field->setPosted(['text' => self::POSTED]);
        return $field;
    }
}
