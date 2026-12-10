<?php

declare(strict_types=1);

namespace Tests\Support;

use Dotenv\Dotenv;

/**
 * Сегодняшний файл лога сайта. Сайт называет файл по дате в своём часовом поясе (config.php, TIMEZONE), а консоль
 * тестов работает в поясе PHP (в Docker — UTC): с полуночи сайта до полуночи UTC даты расходятся
 */
final class SiteLog
{
    private static ?\DateTimeZone $timezone = null;

    /** Путь к файлу относительно корня проекта */
    public static function getFile(): string
    {
        return 'log/' . (new \DateTimeImmutable('now', self::getTimezone()))->format('Y-m-d') . '.log';
    }

    /** Часовой пояс сайта: конфиг загружается так же, как в Kernel::initConfig() ядра */
    private static function getTimezone(): \DateTimeZone
    {
        if (self::$timezone === null) {
            $root = dirname(__DIR__, 2) . '/';   // корень сайта: и при запуске тестов пакета (-c vendor/simflex/…)
            Dotenv::createImmutable($root)->safeLoad();
            require_once $root . 'config.php';
            $config = new \App\Config();
            $config->load();
            self::$timezone = new \DateTimeZone((string)$config->timezone);
        }

        return self::$timezone;
    }
}
