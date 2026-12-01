<?php

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;

/**
 * Корень веб-сервера - public/: снаружи доступны только index.php и статика
 */
class PublicRootCest
{
    public function tryToGetCodeAndConfigs(AcceptanceTester $I): void
    {
        $I->amOnPage('/');

        // файл => строка, которая выдала бы его содержимое
        $files = [
            '/.env' => 'DB_PASS',
            '/config.php' => 'namespace App',
            '/composer.json' => 'simflex/core',
            '/Core/Privilege.php' => 'namespace App',
            '/sf' => 'runConsole',
            '/vendor/autoload.php' => 'autoload_real.php',
            '/vendor/simflex/core/src/Kernel.php' => 'namespace Simflex',
            '/provider/routes.php' => '<?php',
            '/theme/default/index.tpl' => '<?php',
            '/' . $I->logFile() => 'CODECEPT_LOG_MARKER',
        ];
        // маркер, которого нет нигде, кроме файла лога (лог очищается перед каждым тестом)
        file_put_contents($I->logFile(), "CODECEPT_LOG_MARKER\n", FILE_APPEND);
        foreach ($files as $url => $marker) {
            $body = $this->fetch($I, $url)['body'];
            $I->assertStringNotContainsString($marker, $body, "$url must not be served");
        }
    }

    public function tryToRunScriptsOtherThanIndex(AcceptanceTester $I): void
    {
        $file = 'public/uf/files/codecept_probe.php';
        // каталога загрузок может не быть (свежий сайт): создаём и убираем за собой
        $dir = codecept_root_dir('public/uf/files');
        $created = !is_dir($dir) && mkdir($dir, 0777, true);
        $I->writeToFile($file, '<?php echo "PROBE_" . "EXECUTED";');
        try {
            $I->amOnPage('/');
            $res = $this->fetch($I, '/uf/files/codecept_probe.php');
            $I->assertStringNotContainsString('PROBE_EXECUTED', $res['body']);
            $I->assertStringNotContainsString('<?php', $res['body']);
        } finally {
            $I->deleteFile($file);
            if ($created) {
                rmdir($dir);
            }
        }
    }

    public function tryToGetSiteAssets(AcceptanceTester $I): void
    {
        $I->amOnPage('/');
        $this->seeAllAssetsServed($I);
    }

    public function tryToServeUploadedHtmlWithSecurityHeaders(AcceptanceTester $I): void
    {
        $url = '/uf/files/codecept-headers-' . bin2hex(random_bytes(6)) . '.html';
        $file = 'public' . $url;
        $html = '<!doctype html><title>Codecept</title><p>Проверка заголовков</p>';
        $I->writeToFile($file, $html);
        try {
            $I->amOnPage('/');
            $response = $this->fetch($I, $url);
            $I->assertSame(200, $response['status']);
            $I->assertSame($html, $response['body']);
            $I->assertSame('nosniff', $response['contentTypeOptions']);
            $I->assertMatchesRegularExpression('/(?:^|;)\s*sandbox\s*(?:;|$)/', (string)$response['contentSecurityPolicy']);
        } finally {
            $I->deleteFile($file);
        }
    }

    public function tryToGetPublishedAdminAssets(AcceptanceTester $I): void
    {
        $I->amOnPage('/admin');
        $I->seeElementInDOM('link[href^="/cache/assets/"]');
        $this->seeAllAssetsServed($I);

        // в публичную директорию копируется только статика
        $I->assertSame([], array_filter(
            iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
                'public/cache/assets',
                \FilesystemIterator::SKIP_DOTS
            ))),
            fn(\SplFileInfo $f) => preg_match('/\.(php\d?|phtml|tpl|scss|json|md)$/i', $f->getFilename())
        ));
    }

    private function seeAllAssetsServed(AcceptanceTester $I): void
    {
        $urls = $I->executeJS(
            'return [...document.querySelectorAll("link[href], script[src]")]
                .map(e => e.getAttribute("href") || e.getAttribute("src"))
                .filter(u => u.startsWith("/") && !u.startsWith("//"))'
        );
        $I->assertNotEmpty($urls);
        foreach ($urls as $url) {
            $I->assertSame(200, $this->fetch($I, $url)['status'], "$url must be served");
        }
    }

    /**
     * @return array{status: int, body: string, contentTypeOptions?: ?string, contentSecurityPolicy?: ?string}
     */
    private function fetch(AcceptanceTester $I, string $url): array
    {
        return $I->executeAsyncJS(
            'const done = arguments[arguments.length - 1];
            fetch(arguments[0]).then(r => r.text().then(body => done({
                status: r.status, body,
                contentTypeOptions: r.headers.get("X-Content-Type-Options"),
                contentSecurityPolicy: r.headers.get("Content-Security-Policy")
            })))
                .catch(e => done({status: 0, body: String(e)}));',
            [$url]
        );
    }
}
