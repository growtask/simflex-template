<?php

use Simflex\Core\Admin\MenuItem;
use Simflex\Core\System\ExtensionConfig;
use Tests\Support\Admin\FieldsSection;

$fieldsClasses = dirname(__DIR__, 2) . '/tests/Support/Admin/';
require_once $fieldsClasses . 'FieldsRecord.php';
require_once $fieldsClasses . 'FieldsRow.php';
require_once $fieldsClasses . 'FieldsSection.php';

return new class () extends ExtensionConfig {
    public string $name = 'codecept_fields';
    public int $loadOrder = 1000;
    protected array $adminHandlers = [FieldsSection::class];

    public function getAdminMenu(): array
    {
        return [new MenuItem('Тестовые поля', '/codecept-fields', FieldsSection::class, hidden: true)];
    }
};
