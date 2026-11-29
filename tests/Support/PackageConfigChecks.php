<?php

declare(strict_types=1);

namespace Tests\Support;

use Simflex\Core\Admin\MenuItem;
use Simflex\Core\Admin\Table\Table;
use Simflex\Core\Http\ComponentBase;
use Simflex\Core\System\ExtensionConfig;
use Simflex\Core\System\ModelBase;
use Simflex\Core\System\Privilege;

trait PackageConfigChecks
{
    private function assertComponentConfiguration(ExtensionConfig $config): void
    {
        foreach ($config->getRoutes() as $path => $class) {
            $this->assertTrue(is_subclass_of($class, ComponentBase::class), "маршрут $path: $class");
        }

        foreach ($config->getComponents() as $class) {
            $this->assertTrue(is_subclass_of($class, ComponentBase::class), $class);
        }
    }

    private function assertHandlerConfiguration(ExtensionConfig $config): void
    {
        $handlers = $config->getAdminHandlers();
        $this->assertNotEmpty($handlers);
        foreach ($handlers as $class) {
            $this->assertTrue(is_subclass_of($class, Table::class), $class);
            $this->assertTrue(is_subclass_of($class::getModel(), ModelBase::class), $class . ': модель');
        }
    }

    /**
     * @param MenuItem[] $items конечные пункты меню
     * @param array<class-string<Table>, list<string>> $disabledActions
     */
    private function assertMenuConfiguration(ExtensionConfig $config, array $items, array $disabledActions = []): void
    {
        $privileges = [...array_keys($config->getPrivileges()), Privilege::DEV, Privilege::ADMIN];
        $handlers = $config->getAdminHandlers();

        foreach ($items as $item) {
            $this->assertContains($item->handler, $handlers, $item->name);
            $this->assertContains($item->privilege, $privileges, $item->name);
        }
        $this->assertEqualsCanonicalizing($handlers, array_map(fn(MenuItem $item) => $item->handler, $items));

        foreach ($handlers as $handler) {
            foreach (['privilegeAdd', 'privilegeEdit', 'privilegeDelete'] as $property) {
                $privilege = (new \ReflectionProperty($handler, $property))->getValue();
                if (in_array($property, $disabledActions[$handler] ?? [], true)) {
                    $this->assertNull($privilege, "$handler::$property");
                } else {
                    $this->assertContains($privilege, $privileges, "$handler::$property");
                }
            }
        }
    }

    private function assertCronConfiguration(ExtensionConfig $config): void
    {
        foreach ($config->getCronJobs() as $key => $job) {
            $this->assertTrue(method_exists(...$job->handler), "задача cron $key");
        }
    }
}
