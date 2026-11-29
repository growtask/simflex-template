<?php

namespace Tests\Support\Admin;

use Closure;
use Tests\Support\AcceptanceTester;

final class FieldsFixture
{
    public const SECTION = '/admin/codecept-fields';

    /** @param Closure(int): void $test */
    public static function run(AcceptanceTester $I, Closure $test): void
    {
        $providerPath = codecept_root_dir('provider/extensions/codecept.php');
        $provider = fopen($providerPath, 'x');
        if ($provider === false) {
            throw new \RuntimeException('Не удалось создать временный провайдер');
        }

        $fieldsCreated = false;
        $rowsCreated = false;
        try {
            $template = file_get_contents(__DIR__ . '/fields-provider.php');
            if ($template === false || fwrite($provider, $template) !== strlen($template)) {
                throw new \RuntimeException('Не удалось записать временный провайдер');
            }
            fflush($provider);
            $I->runSql(
                "CREATE TABLE codecept_fields (fields_id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL, `start` DATETIME NOT NULL, tags VARCHAR(255) NOT NULL DEFAULT '',
                    time_create TIMESTAMP DEFAULT CURRENT_TIMESTAMP, time_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"
            );
            $fieldsCreated = true;
            $I->runSql(
                'CREATE TABLE codecept_fields_row (row_id INT AUTO_INCREMENT PRIMARY KEY,
                    fields_id INT NOT NULL, path VARCHAR(255) NOT NULL,
                    time_create TIMESTAMP DEFAULT CURRENT_TIMESTAMP, time_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP)'
            );
            $rowsCreated = true;
            $I->runSql('INSERT INTO codecept_fields (name, `start`) VALUES (?, NOW())', ['Codecept fields']);
            $fieldsId = (int)$I->grabRowsFromSql('SELECT fields_id FROM codecept_fields')[0]['fields_id'];
            $I->runSql('INSERT INTO codecept_fields_row (fields_id, path) VALUES (?, ?)', [$fieldsId, '/codecept-1.webp']);
            $test($fieldsId);
        } finally {
            fclose($provider);
            unlink($providerPath);
            if ($rowsCreated) {
                $I->runSql('DROP TABLE codecept_fields_row');
            }
            if ($fieldsCreated) {
                $I->runSql('DROP TABLE codecept_fields');
            }
        }
    }
}
