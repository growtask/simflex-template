<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\Http\Request;
use Simflex\Core\Layout\Components\Email\EmailFeedback\EmailFeedbackMain\EmailFeedbackMainType;
use Simflex\Core\Layout\Components\Email\EmailFeedback\EmailFeedbackMain\Layout as EmailFeedbackMain;
use Simflex\Core\Layout\Components\Email\EmailMarketing\EmailMarketingMain\EmailMarketingMainType;
use Simflex\Core\Layout\Components\Email\EmailMarketing\EmailMarketingMain\Layout as EmailMarketingMain;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsButton\Layout as EmailPartsButton;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsFooter\Layout as EmailPartsFooter;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsHighlight\Layout as EmailPartsHighlight;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsOrder\EmailPartsOrderStatus;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsOrder\Layout as EmailPartsOrder;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsThumb\Layout as EmailPartsThumb;
use Simflex\Core\Layout\Components\Email\EmailParts\EmailPartsUnsubscribe\Layout as EmailPartsUnsubscribe;
use Simflex\Core\Layout\Components\Email\EmailRequests\EmailRequestsMain\EmailRequestsMainType;
use Simflex\Core\Layout\Components\Email\EmailRequests\EmailRequestsMain\Layout as EmailRequestsMain;
use Simflex\Core\Mail\EmailDemo;
use Simflex\Core\Mail\EmailText;
use Simflex\Core\Mail\Mail;
use Simflex\Core\System\Container;
use Simflex\Core\System\Settings;

/**
 * Письма (раздел Email): экранирование, абсолютные адреса, пустые части, отписка, текстовая версия, запрет того, чего
 * не понимают почтовые программы
 */
class EmailComponentsTest extends Unit
{
    private ?array $settings = null;
    private mixed $config = null;
    private mixed $request = null;

    protected function _before(): void
    {
        $values = new \ReflectionProperty(Settings::class, 'values');
        $this->settings = $values->getValue();
        $values->setValue(null, ['site_name' => 'Test site', 'phone' => '+7 (495) 123-45-67']);
        $this->config = Container::isSet('config') ? Container::get('config') : null;
        $this->request = Container::isSet('request') ? Container::get('request') : null;
        Container::set('config', (object)['theme' => 'default', 'devMode' => true]);
        Container::set('request', Request::create('/', server: ['HTTP_HOST' => 'site.test', 'HTTPS' => 'on']));
    }

    protected function _after(): void
    {
        (new \ReflectionProperty(Settings::class, 'values'))->setValue(null, $this->settings);
        Container::set('config', $this->config);
        Container::set('request', $this->request);
    }

    public function testButtonEscapesTextAndMakesUrlAbsolute(): void
    {
        $html = EmailPartsButton::drawEmailPartsButton('<К заказу>', '/user/orders/1?a=1&b="2"');

        $this->assertStringContainsString('&lt;К заказу&gt;', $html);
        $this->assertStringContainsString('href="https://site.test/user/orders/1?a=1&amp;b=&quot;2&quot;"', $html);
        $this->assertSame('', EmailPartsButton::drawEmailPartsButton('', '/'));
        $this->assertSame('', EmailPartsButton::drawEmailPartsButton('К заказу', ''));
    }

    public function testEmptyHighlightAndFooterAreNotDrawn(): void
    {
        $this->assertSame('', EmailPartsHighlight::drawEmailPartsHighlight('Трек-номер', ''));
        $this->assertSame('', EmailPartsFooter::drawEmailPartsFooter('', '', [], []));
    }

    public function testFooterSplitsLinksAndSkipsUnknownNetworks(): void
    {
        $links = array_map(static fn(int $index): array => ['text' => "Link$index", 'href' => "/l$index"], range(1, 8));
        $html = EmailPartsFooter::drawEmailPartsFooter(null, 'a@example.test', ['telegram' => 'https://t.me/x', 'max' => '', 'other' => '#'], $links);

        $this->assertStringContainsString('tel:+74951234567', $html);
        $this->assertStringContainsString('mailto:a@example.test', $html);
        $this->assertStringContainsString('alt="Telegram"', $html);
        $this->assertStringNotContainsString('alt="MAX"', $html);
        $this->assertStringContainsString('Link6', $html);
        $this->assertStringNotContainsString('Link7', $html);
    }

    public function testThumbHasPlaceholderAndOptionalQuantity(): void
    {
        $html = EmailPartsThumb::drawEmailPartsThumb('Наушники "X2"', qty: 3);
        $this->assertMatchesRegularExpression('#src="https://site\.test/cache/assets/\w+/placeholder\.png#', $html);
        $this->assertStringContainsString('alt="Наушники &quot;X2&quot;, 3 шт."', $html);
        $this->assertStringContainsString('>3</span>', $html);
        $this->assertStringNotContainsString('</span>', EmailPartsThumb::drawEmailPartsThumb('X2', '/a.jpg'));
    }

    public function testOrderLimitsThumbsAndColorsStatus(): void
    {
        $html = EmailPartsOrder::drawEmailPartsOrder(
            title: 'Заказ № 1',
            text: '',
            status: 'Отменён',
            statusStyle: EmailPartsOrderStatus::Error,
            sections: [['title' => 'Пустой раздел', 'rows' => ['pin' => '']]],
            products: EmailDemo::getOrderProducts(12),
        );
        $this->assertSame(EmailPartsOrder::MAX_PRODUCTS, substr_count($html, 'alt="Наушники X2, 10 шт."'));
        $this->assertStringContainsString('color:#cc2929;">Отменён', $html);
        $this->assertStringNotContainsString('Пустой раздел', $html);

        $withoutProducts = EmailPartsOrder::drawEmailPartsOrder(title: 'Заказ', text: 'Текст');
        $this->assertStringNotContainsString('Ваш заказ:', $withoutProducts);
    }

    public function testUnsubscribeIsOnlyInMarketingAndOffersLinkOnlyWithAddress(): void
    {
        $marketing = EmailMarketingMain::drawEmailMarketingMain(EmailMarketingMainType::Subscribe, code: 'A<1', layout: EmailDemo::LAYOUT);
        $this->assertStringContainsString('Отписаться или настроить рассылку', $marketing);
        $this->assertStringContainsString('A&lt;1', $marketing);
        $request = EmailRequestsMain::drawEmailRequestsMain(EmailRequestsMainType::Callback, '/catalog', layout: EmailDemo::LAYOUT);
        $this->assertStringNotContainsString('Отписаться', $request);
        $this->assertStringContainsString('+7 (495) 123-45-67', $request);
        $this->assertStringNotContainsString('Отписаться', EmailPartsUnsubscribe::drawEmailPartsUnsubscribe('Магазин'));
    }

    public function testFeedbackTextFollowsData(): void
    {
        $draw = static fn(int $points): string => EmailFeedbackMain::drawEmailFeedbackMain(
            EmailFeedbackMainType::ReviewPublished,
            '/reviews',
            points: $points,
            layout: EmailDemo::LAYOUT,
        );
        $this->assertStringContainsString('51 балл на вашем счёте', $draw(51));
        $this->assertStringNotContainsString('на вашем счёте', $draw(0));
    }

    public function testTextHelpers(): void
    {
        $this->assertSame('Алексей, спасибо', EmailText::address('Алексей', 'спасибо'));
        $this->assertSame('Спасибо', EmailText::address(' ', 'спасибо'));
        $this->assertSame(
            ['1 балл', '2 балла', '5 баллов', '11 баллов', '21 балл', '112 баллов', '1 280 баллов'],
            array_map(EmailText::points(...), [1, 2, 5, 11, 21, 112, 1280])
        );
    }

    public function testTextVersionHasNoServiceParts(): void
    {
        $text = Mail::toText(EmailMarketingMain::drawEmailMarketingMain(
            EmailMarketingMainType::Promo,
            title: 'Распродажа',
            text: 'Скидки & подарки.',
            href: '/sale',
            list: ['До 40%'],
            layout: EmailDemo::LAYOUT,
        ));

        $this->assertStringContainsString("Распродажа\nСкидки & подарки.\n• До 40%", $text);
        $this->assertStringContainsString('К распродаже https://site.test/sale', $text);
        $this->assertSame(1, substr_count($text, 'Скидки & подарки.'), 'Прехедер не попадает в текст');
        foreach (['@media', 'color-scheme', 'mso', '<'] as $service) {
            $this->assertStringNotContainsString($service, $text);
        }
    }

    /**
     * Gmail обрезает письма больше 102 КБ; переменные, SVG и flex почтовые программы не понимают
     */
    public function testLetterUsesOnlySupportedMarkup(): void
    {
        $html = EmailMarketingMain::drawEmailMarketingMain(
            EmailMarketingMainType::NewArrivals,
            products: EmailDemo::PRODUCTS,
            layout: EmailDemo::LAYOUT,
        );
        $this->assertLessThan(102 * 1024, strlen($html));
        $this->assertDoesNotMatchRegularExpression('#var\(--|<svg|display:\s*(flex|grid)|<script|(src|href)="/#', $html);
        $this->assertSame(substr_count($html, '<table'), substr_count($html, 'role="presentation"'));
        $this->assertSame(substr_count($html, '<table'), substr_count($html, '</table>'));
    }
}
