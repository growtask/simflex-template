<?php

namespace Tests\Unit\Admin;

use Codeception\Test\Unit;
use Simflex\Core\Admin\Auth;

class AuthTest extends Unit
{
    public function testAuthRedirectRequiresRootRelativePath(): void
    {
        $getSafeRedirect = new \ReflectionMethod(Auth::class, 'getSafeRedirect');
        foreach (['/', '/admin/account', '/admin?next=https://example.invalid'] as $path) {
            $this->assertSame($path, $getSafeRedirect->invoke(null, $path));
        }
        foreach ([
            '', 'admin', 'https://example.invalid', '//example.invalid', '/\example.invalid', "/\t/example.invalid",
        ] as $path) {
            $this->assertSame('/', $getSafeRedirect->invoke(null, $path));
        }
    }
}
