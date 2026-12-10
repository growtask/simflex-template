<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;
use Simflex\Ecom\Layout\Components\Market\Form\FormAssent\FormAssentType;
use Simflex\Ecom\Layout\Components\Market\Form\FormAssent\Layout as Assent;
use Simflex\Ecom\Layout\Components\Market\Form\FormLogin\FormLoginState;
use Simflex\Ecom\Layout\Components\Market\Form\FormLogin\FormLoginWay;
use Simflex\Ecom\Layout\Components\Market\Form\FormLogin\Layout as Login;
use Simflex\Ecom\Layout\Components\Market\Form\FormRegister\FormRegisterWay;
use Simflex\Ecom\Layout\Components\Market\Form\FormRegister\Layout as Register;
use Simflex\Ecom\Layout\Components\Market\Form\FormReset\FormResetType;
use Simflex\Ecom\Layout\Components\Market\Form\FormReset\Layout as Reset;
use Simflex\Ecom\Layout\Components\Market\Form\FormVerify\Layout as Verify;

/**
 * Компоненты магазина, часть 6a плана дизайн-системы (Figma Market/Form): вход, регистрация, сброс пароля
 */
class MarketFormComponentsTest extends Unit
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

    public function testLoginWays(): void
    {
        // действие /auth читает почту и телефон из поля phone
        $email = Login::drawFormLogin(hidden: ['csrf' => '<t>']);
        $this->assertStringContainsString('name="phone"', $email);
        $this->assertStringContainsString('value="&lt;t&gt;"', $email);
        $this->assertStringContainsString('data-sf-form-way="phone"', $email);

        $password = Login::drawFormLogin(FormLoginWay::Password, FormLoginState::Error);
        $this->assertStringContainsString('name="password"', $password);
        $this->assertStringContainsString('Неверный логин или пароль', $password);
        $this->assertStringNotContainsString('data-sf-form-way', $password);

        $this->assertStringContainsString('aria-busy="true"', Login::drawFormLogin(state: FormLoginState::Loading));
    }

    public function testVerifyAndReset(): void
    {
        $verify = Verify::drawFormVerify(wait: 90);
        $this->assertStringContainsString('data-sf-code-input', $verify);
        $this->assertStringContainsString('1:30', $verify);

        $this->assertStringContainsString('name="email"', Reset::drawFormReset());
        $sent = Reset::drawFormReset(FormResetType::Sent, email: '<a@b.ru>');
        $this->assertStringContainsString('&lt;a@b.ru&gt;', $sent);
        $this->assertStringContainsString('Отправить снова', $sent);
    }

    public function testRegisterAndConsents(): void
    {
        $html = Register::drawFormRegister(FormRegisterWay::Password);
        $this->assertStringContainsString('name="password_repeat"', $html);
        $this->assertStringContainsString('data-sf-form-rule="digit"', $html);
        $this->assertStringContainsString('name="consent"', $html);
        $this->assertStringContainsString('name="in_mailing"', $html);

        $this->assertStringNotContainsString('required', Assent::drawFormAssent(FormAssentType::Notify));
    }
}
