<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\System\FileUsage;
use Tests\Support\MockDb;

class FileUsageTest extends Unit
{
    use MockDb;

    public function testSearchesLiteralAndEncodedPathsInTextColumns(): void
    {
        $db = $this->mockRows([['COUNT(*)' => '2'], ['COUNT(*)' => '0']], $queries);
        $db->method('assoc')->willReturn([
            ['TABLE_NAME' => 'page', 'COLUMN_NAME' => 'intro'],
            ['TABLE_NAME' => 'page', 'COLUMN_NAME' => 'body'],
            ['TABLE_NAME' => 'post', 'COLUMN_NAME' => 'body'],
            ['TABLE_NAME' => 'logs', 'COLUMN_NAME' => 'body'],
        ]);

        self::assertSame(['page' => 2], (new FileUsage(['logs']))->find('/uf/Файл_100%.png'));
        self::assertCount(3, $queries);
        self::assertStringContainsString('information_schema.COLUMNS', $queries[0][0]);
        self::assertStringContainsString('FROM `page`', $queries[1][0]);
        self::assertStringContainsString('FROM `post`', $queries[2][0]);
        self::assertSame(4, substr_count($queries[1][0], "ESCAPE '!'"));
        self::assertSame(2, substr_count($queries[2][0], "ESCAPE '!'"));
        $raw = '%/uf/Файл!_100!%.png%';
        $encoded = '%/uf/!%D0!%A4!%D0!%B0!%D0!%B9!%D0!%BB!_100!%25.png%';
        self::assertSame([$raw, $encoded, $raw, $encoded], array_values($queries[1][1]));
        self::assertSame([$raw, $encoded], array_values($queries[2][1]));
    }
}
