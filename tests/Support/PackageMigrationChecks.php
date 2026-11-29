<?php

declare(strict_types=1);

namespace Tests\Support;

use Simflex\Core\DB\Migration;
use Simflex\Core\DB\Schema;
use Simflex\Core\DB\Schema\Table;

/**
 * Миграции пакета: пронумерованы по порядку; откат удаляет созданные таблицы и колонки таблицы user
 */
trait PackageMigrationChecks
{
    use MockDb;

    abstract protected function migrationDirectory(): string;

    /** @return array<string, list<string>> */
    protected function expectedAddedColumns(): array
    {
        return [];
    }

    public function testNumbering(): void
    {
        $files = array_map('basename', glob($this->migrationDirectory() . '/*.php'));
        sort($files, SORT_NATURAL);
        $this->assertNotEmpty($files);
        foreach ($files as $i => $file) {
            $this->assertMatchesRegularExpression('/^' . sprintf('%02d', $i + 1) . '_[a-z0-9_]+\.php$/', $file);
        }
    }

    public function testDownDropsWhatUpCreates(): void
    {
        foreach (glob($this->migrationDirectory() . '/*.php') as $file) {
            $migration = include $file;
            $this->assertInstanceOf(Migration::class, $migration, $file);

            $queries = [];
            $this->mockDb()->method('query')->willReturnCallback(function (string $q) use (&$queries) {
                $queries[] = trim($q);
                return true;
            });
            $schema = $this->newSchema();
            $seeds = new \ReflectionProperty(Schema::class, 'awaitingSeed');

            $migration->up($schema);
            // данные ($s->seed()) пишут модели приложения, здесь — только схема
            $seeds->setValue($schema, []);
            $this->assertTrue($schema->commit(), basename($file));
            $created = $this->matchAll($queries, '/^CREATE TABLE `([a-z_]+)`/');
            $added = $this->matchAll($queries, '/ADD COLUMN `([a-z_]+)`/');

            // откат — на новой схеме, где таблица user уже есть и таблицы, созданные миграцией
            $queries = [];
            $existing = (new \ReflectionProperty(Schema::class, 'sessionCreated'))->getValue($schema);
            $schema = $this->newSchema($existing);
            $migration->down($schema);
            $seeds->setValue($schema, []);
            $this->assertTrue($schema->commit(), basename($file));
            $dropped = $this->matchAll($queries, '/^DROP TABLE IF EXISTS `([a-z_]+)`/');
            $droppedColumns = $this->matchAll($queries, '/DROP COLUMN `([a-z_]+)`/');

            $this->assertEqualsCanonicalizing($created, $dropped, basename($file));
            foreach ($this->expectedAddedColumns()[basename($file)] ?? [] as $column) {
                $this->assertContains($column, $added, basename($file));
            }
            $this->assertEqualsCanonicalizing($added, $droppedColumns, basename($file));
        }
    }

    /**
     * Схема без обращения к БД, в которой уже есть таблица user ядра (миграции пакета добавляют ей колонки)
     */
    private function newSchema(array $existing = []): Schema
    {
        $schema = (new \ReflectionClass(Schema::class))->newInstanceWithoutConstructor();
        $user = new Table('user', true);
        $user->addColumn('user_id', 'int', 11);
        $user->keepParams();
        (new \ReflectionProperty(Schema::class, 'tables'))->setValue($schema, $existing + ['user' => $user]);

        return $schema;
    }

    /**
     * @return list<string> все совпадения первой группы шаблона во всех запросах
     */
    private function matchAll(array $queries, string $pattern): array
    {
        $found = [];
        foreach ($queries as $query) {
            if (preg_match_all($pattern, $query, $m)) {
                array_push($found, ...$m[1]);
            }
        }

        return $found;
    }
}
