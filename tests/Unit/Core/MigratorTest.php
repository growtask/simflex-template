<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\DB\Cli\Migrator;
use Simflex\Core\System\Container;
use Tests\Support\MockDb;

class MigratorTest extends Unit
{
    use MockDb;

    public function testUpAppliesOnlyNewMigrationsInNumericOrder(): void
    {
        $this->withMigrations(function (Migrator $migrator): void {
            $this->stubDatabase([['id' => 1, 'file' => '00_migration']], $queries);
            $migrator->up('2');
            $writes = $this->writes($queries);

            self::assertCount(4, $writes);
            self::assertStringStartsWith('CREATE TABLE `audit_2_first`', $writes[0][0]);
            self::assertSame(['2_first'], $writes[1][1]);
            self::assertStringStartsWith('CREATE TABLE `audit_10_second`', $writes[2][0]);
            self::assertSame(['10_second'], $writes[3][1]);
        });
    }

    public function testUpRollsBackSchemaWhenMigrationRecordCannotBeSaved(): void
    {
        $this->withMigrations(function (Migrator $migrator): void {
            $this->stubDatabase([['id' => 1, 'file' => '00_migration']], $queries, false);
            $migrator->up();
            $writes = $this->writes($queries);

            self::assertCount(3, $writes);
            self::assertStringStartsWith('CREATE TABLE `audit_2_first`', $writes[0][0]);
            self::assertSame(['2_first'], $writes[1][1]);
            self::assertSame('DROP TABLE IF EXISTS `audit_2_first`', $writes[2][0]);
        });
    }

    public function testDownUsesReverseOrderAndKeepsTheBootstrap(): void
    {
        $this->withMigrations(function (Migrator $migrator): void {
            $this->stubDatabase([['id' => 3, 'file' => '10_second'], ['id' => 2, 'file' => '2_first']], $queries);
            $migrator->down('all');
            $writes = $this->writes($queries);

            self::assertStringContainsString("`file` <> '00_migration'", $queries[0][0]);
            self::assertStringContainsString('ORDER BY `id` DESC', $queries[0][0]);
            self::assertCount(4, $writes);
            self::assertSame('DROP TABLE IF EXISTS `audit_10_second`', $writes[0][0]);
            self::assertSame([3], $writes[1][1]);
            self::assertSame('DROP TABLE IF EXISTS `audit_2_first`', $writes[2][0]);
            self::assertSame([2], $writes[3][1]);
        });
    }

    private function withMigrations(callable $test): void
    {
        $root = sys_get_temp_dir() . '/simflex-migrate-' . bin2hex(random_bytes(6));
        $directory = $root . '/database/migrations';
        mkdir($directory, 0700, true);
        $previous = getcwd();
        $fixture = <<<'MIGRATION'
<?php
use Simflex\Core\DB\Migration;
use Simflex\Core\DB\Schema;

return new class () implements Migration {
    public function up(Schema $schema): void
    {
        $schema->createTable('audit_' . basename(__FILE__, '.php'), fn(Schema\Table $table) => $table->id('id'));
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('audit_' . basename(__FILE__, '.php'));
    }
};
MIGRATION;
        try {
            foreach (['00_migration', '2_first', '10_second'] as $name) {
                file_put_contents($directory . '/' . $name . '.php', $fixture);
            }
            chdir($root);
            $test(new Migrator());
        } finally {
            chdir($previous);
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
            rmdir($root . '/database');
            rmdir($root);
        }
    }

    private function stubDatabase(array $applied, ?array &$queries, bool $saveMigration = true): void
    {
        $queries = [];
        $db = $this->mockDb();
        Container::getConfig()->db = ['name' => 'unit'];
        $db->method('result')->willReturn(true);
        $db->method('insertId')->willReturn('4');
        $db->method('query')->willReturnCallback(function (string $sql, array $params) use ($applied, &$queries, $saveMigration) {
            $queries[] = [$sql, $params];
            if (preg_match('/^select .* FROM `migration`/i', $sql)) {
                return new \ArrayIterator($applied);
            }
            if (str_contains($sql, 'information_schema.TABLES')) {
                return new \ArrayIterator(array_map(static fn(array $row) => [
                    'TABLE_NAME' => 'audit_' . $row['file'],
                    'AUTO_INCREMENT' => null,
                ], $applied));
            }
            if (preg_match('/^insert\s+into `migration`/i', $sql)) {
                return $saveMigration;
            }
            return true;
        });
        $db->method('fetch')->willReturnCallback(function (mixed $result) {
            if (!$result instanceof \ArrayIterator || !$result->valid()) {
                return false;
            }
            $row = $result->current();
            $result->next();
            return $row;
        });
    }

    private function writes(array $queries): array
    {
        return array_values(array_filter($queries, static fn(array $entry) => preg_match('/^(create table|drop table|insert|delete)/i', $entry[0])));
    }
}
