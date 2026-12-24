<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Layout\Components\Parts\PartsDelivery\PartsDeliveryList\Layout as PartsDeliveryList;
use Simflex\Core\Layout\Components\Parts\PartsDelivery\PartsDeliveryLogo\PartsDeliveryLogoService;
use Simflex\Core\Layout\Components\Parts\PartsDelivery\PartsDeliveryLogo\PartsDeliveryLogoStyle;
use Simflex\Core\Layout\Components\Parts\PartsDelivery\PartsDeliveryLogo\Layout as PartsDeliveryLogo;
use Simflex\Core\Layout\Components\Parts\PartsPayments\PartsPaymentsList\Layout as PartsPaymentsList;
use Simflex\Core\Layout\Components\Parts\PartsPayments\PartsPaymentsLogo\Layout as PartsPaymentsLogo;
use Simflex\Core\Layout\Components\Parts\PartsPayments\PartsPaymentsLogo\PartsPaymentsLogoStyle;
use Simflex\Core\Layout\Components\Parts\PartsPayments\PartsPaymentsLogo\PartsPaymentsLogoSystem;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;

/**
 * Parts/Payment и Parts/Delivery (блоки Payment и Delivery в Figma): знак и ряд знаков
 */
class PartsPaymentDeliveryTest extends Unit
{
    private mixed $configBackup;

    protected function _before(): void
    {
        $this->configBackup = Container::isSet('config') ? Container::get('config') : null;
        Container::set('config', (object)['theme' => 'default', 'devMode' => true]);
        Container::set('location', Location::Site);
    }

    protected function _after(): void
    {
        Container::set('config', $this->configBackup);
    }

    public function testPaymentLogoStylesPickFile(): void
    {
        $color = PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::Visa);
        $this->assertStringContainsString('payment-logo payment-logo_style_color', $color);
        $this->assertStringContainsString('images/payment/visa.svg', $color);
        $this->assertStringContainsString('alt="Visa"', $color);
        $this->assertStringContainsString('<span', $color);
        $this->assertStringContainsString('images/payment/mir-mono.svg', PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::Mir, PartsPaymentsLogoStyle::Monochrome));
        $this->assertStringContainsString(
            'images/payment/google-pay-dark.svg',
            PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::GooglePay, PartsPaymentsLogoStyle::MonochromeDark)
        );
        $custom = PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::Qiwi, label: 'Кошелёк', src: '/assets/default/images/brand/logo.svg', className: 'footer__pay');
        $this->assertStringContainsString('alt="Кошелёк"', $custom);
        $this->assertStringContainsString('src="/assets/default/images/brand/logo.svg"', $custom);
        $this->assertStringContainsString('footer__pay', $custom);
    }

    public function testLogoWithHrefIsLink(): void
    {
        $html = PartsDeliveryLogo::drawPartsDeliveryLogo(PartsDeliveryLogoService::Cdek, href: '/delivery/cdek');
        $this->assertStringContainsString('<a ', $html);
        $this->assertStringContainsString('href="/delivery/cdek"', $html);
        $this->assertStringContainsString('alt="СДЭК"', $html);
    }

    public function testDeliveryLogoFilesExist(): void
    {
        $dir = dirname(__DIR__, 3) . '/public/assets/default/images/delivery/';
        foreach (PartsDeliveryLogoService::cases() as $service) {
            foreach (PartsDeliveryLogoStyle::cases() as $style) {
                $this->assertFileExists($dir . $service->value . $style->suffix() . '.svg');
            }
        }
        $dir = dirname(__DIR__, 3) . '/public/assets/default/images/payment/';
        foreach (PartsPaymentsLogoSystem::cases() as $system) {
            foreach (PartsPaymentsLogoStyle::cases() as $style) {
                $this->assertFileExists($dir . $system->value . $style->suffix() . '.svg');
            }
        }
    }

    public function testMissingImageIsNotRendered(): void
    {
        // в теме без файлов знаков ничего не выводится: ни знак, ни ряд
        Container::set('config', (object)['theme' => 'no-such-theme', 'devMode' => true]);
        $this->assertSame('', PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::Visa));
        $this->assertSame('', PartsDeliveryLogo::drawPartsDeliveryLogo(PartsDeliveryLogoService::Ozon, PartsDeliveryLogoStyle::Monochrome));
        $this->assertSame('', PartsPaymentsList::drawPartsPaymentsList());
        $this->assertSame('', PartsDeliveryList::drawPartsDeliveryList([PartsDeliveryLogoService::Cdek]));
        // свой src тоже проверяется: файла нет - ничего не выводится
        $this->assertSame('', PartsPaymentsLogo::drawPartsPaymentsLogo(PartsPaymentsLogoSystem::Visa, src: '/x.svg'));
    }

    public function testListShowsAllOrSelected(): void
    {
        $all = PartsPaymentsList::drawPartsPaymentsList();
        $this->assertStringContainsString('payment-list', $all);
        $this->assertStringContainsString('aria-label="Способы оплаты"', $all);
        $this->assertSame(count(PartsPaymentsLogoSystem::cases()), substr_count($all, 'payment-list__item'));

        $some = PartsDeliveryList::drawPartsDeliveryList([PartsDeliveryLogoService::Ozon, PartsDeliveryLogoService::Cdek], PartsDeliveryLogoStyle::Monochrome);
        $this->assertSame(2, substr_count($some, 'delivery-list__item'));
        $this->assertStringContainsString('images/delivery/ozon-mono.svg', $some);
        $this->assertLessThan(strpos($some, 'cdek-mono'), strpos($some, 'ozon-mono'));
        $this->assertStringNotContainsString('5post', $some);
    }
}
