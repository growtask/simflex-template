<?php

use Simflex\Core\Auth\Models\UserAuth;
use Simflex\Core\DB\Schema;

return new class () implements \Simflex\Core\DB\Migration {
    public function up(Schema $s): void
    {
        if (!UserAuth::bulkDelete('1 = 1')) {
            throw new \RuntimeException('Не удалось отозвать старые токены');
        }
    }

    public function down(Schema $s): void
    {
        // Отозванные токены не восстанавливаются.
    }
};
