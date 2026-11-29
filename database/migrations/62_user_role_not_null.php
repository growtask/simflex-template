<?php

use Simflex\Core\DB\Schema;
use Simflex\Core\Models\User;
use Simflex\Core\Models\UserRole;

/**
 * Роль пользователя обязательна: вход по сессии, cookie и Basic Auth принимает только активную роль,
 * пользователь без роли войти не может. Записям без роли — роль «user» (как при регистрации на сайте).
 */
return new class () implements \Simflex\Core\DB\Migration {
    public function up(Schema $s): void
    {
        if (User::findOne(['role_id' => null])) {
            $role = UserRole::byAlias('user')
                ?? throw new \RuntimeException('Есть пользователи без роли, а роли «user» нет: назначьте роли вручную');
            if (!User::bulkUpdate(['role_id' => (int)$role->role_id], ['role_id' => null])) {
                throw new \RuntimeException('Не удалось назначить роль пользователям без роли');
            }
        }

        $s->table('user', function (Schema\Table $c) {
            $c->integer('role_id')->setNull(false)->setDefault(3);
        });
    }

    public function down(Schema $s): void
    {
        $s->table('user', function (Schema\Table $c) {
            $c->integer('role_id')->setNull()->setDefault(3);
        });
    }
};
