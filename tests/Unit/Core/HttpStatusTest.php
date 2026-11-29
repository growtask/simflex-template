<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class HttpStatusTest extends Unit
{
    public function testCoreAndCmsExtensionsUseResponseForHttpStatus(): void
    {
        $vendor = codecept_root_dir('vendor/simflex');
        $this->assertDirectoryExists($vendor . '/core/src');
        $violations = [];

        foreach (glob($vendor . '/*/composer.json') as $manifest) {
            $package = json_decode((string)file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
            // Только код, которому доступен Response ядра. Пакеты без simflex/core (texted, файловый менеджер) —
            // самостоятельные библиотеки со своим слоем HTTP-ответов: http_response_code() для них норма.
            if ($package['name'] !== 'simflex/core' && !isset($package['require']['simflex/core'])) {
                continue;
            }
            $source = dirname($manifest) . '/src';
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $path = substr($file->getPathname(), strlen($vendor) + 1);
                if (in_array($path, ['core/src/Http/Response.php', 'core/src/Kernel.php'], true)) {
                    continue;
                }

                $tokens = array_values(array_filter(
                    PhpToken::tokenize((string)file_get_contents($file->getPathname())),
                    static fn(PhpToken $token): bool => !$token->isIgnorable()
                ));
                foreach ($tokens as $index => $token) {
                    if (
                        $token->is([T_STRING, T_NAME_FULLY_QUALIFIED])
                        && strtolower(ltrim($token->text, '\\')) === 'http_response_code'
                        && ($tokens[$index + 1]->text ?? null) === '('
                    ) {
                        $violations[] = $path . ':' . $token->line;
                    }
                }
            }
        }

        $this->assertSame([], $violations, 'Используйте Response для установки HTTP-статуса');
    }
}
