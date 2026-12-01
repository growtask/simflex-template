<?php

use Simflex\Core\DB\Schema;

/**
 * Журнал попыток входа для защиты от перебора (Simflex\Core\Auth\LoginThrottle, модель Auth\Models\LoginAttempt).
 * Во время блокировки — одна строка на блокировку: repeats — сколько ещё попыток было, time_update — последняя из
 * них; inactive — логин неактивной учётной записи. Старые записи удаляются при записи новых
 */
return new class () implements \Simflex\Core\DB\Migration {
    public function up(Schema $s): void
    {
        $s->createTable('login_attempt', function (Schema\Table $c) {
            $c->id('attempt_id');
            // время попытки задаёт LoginThrottle (часы PHP): по нему считаются блокировки
            $c->addColumn('time_create', 'datetime')->setNull(false);
            $c->addColumn('login', 'varchar(255)')->setNull(false);
            $c->addColumn('ip', 'varchar(45)')->setNull(false);
            $c->addColumn('user_agent', 'varchar(255)')->setNull(false);
            $c->addColumn('user_id', 'int')->setNull();
            $c->addColumn('success', 'tinyint(1)')->setNull(false)->setDefault(0);
            $c->addColumn('locked', 'tinyint(1)')->setNull(false)->setDefault(0);
            $c->addColumn('repeats', 'int')->setNull(false)->setDefault(0);
            $c->addColumn('inactive', 'tinyint(1)')->setNull(false)->setDefault(0);
            $c->addIndex()->index(['login', 'ip', 'time_create']);
            $c->addIndex()->index('time_create');
        });
    }

    public function down(Schema $s): void
    {
        $s->dropTable('login_attempt');
    }
};
