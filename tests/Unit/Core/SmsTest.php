<?php

namespace Tests\Unit\Core;

use Codeception\Test\Unit;
use Simflex\Core\Sms\Sms;
use Simflex\Core\Sms\DriverFake;

class SmsTest extends Unit
{
    public function testDriverIsResolvedByAlias(): void
    {
        $method = new \ReflectionMethod(Sms::class, 'createDriverByInfo');
        $this->assertInstanceOf(DriverFake::class, $method->invoke(null, ['driver_id' => 1, 'alias' => 'fake']));
        $this->assertNull($method->invoke(null, ['driver_id' => 2, 'alias' => 'nonexistent']));
        $this->assertNull($method->invoke(null, []));
    }
}
