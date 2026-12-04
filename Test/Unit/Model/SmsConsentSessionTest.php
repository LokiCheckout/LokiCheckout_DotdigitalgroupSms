<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Model;

use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

class SmsConsentSessionTest extends TestCase
{
    /**
     * @var DataObject
     */
    private DataObject $data;

    public function testConsentIsFalseByDefault(): void
    {
        $session = $this->getSmsConsentSession();

        $this->assertFalse($session->getTransactionalConsent());
        $this->assertFalse($session->getMarketingConsent());
        $this->assertSame('', $session->getMarketingTelephone());
    }

    public function testStoresChoices(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setTransactionalConsent(true);
        $session->setMarketingConsent(true);
        $session->setMarketingTelephone('+31612345678');

        $this->assertTrue($session->getTransactionalConsent());
        $this->assertTrue($session->getMarketingConsent());
        $this->assertSame('+31612345678', $session->getMarketingTelephone());
    }

    public function testOnlyTrueIsConsent(): void
    {
        $session = $this->getSmsConsentSession();
        $this->data->setData(SmsConsentSession::TRANSACTIONAL_CONSENT, '1');
        $this->data->setData(SmsConsentSession::MARKETING_CONSENT, 1);

        $this->assertFalse($session->getTransactionalConsent());
        $this->assertFalse($session->getMarketingConsent());
    }

    public function testAppliesConsentToUpstream(): void
    {
        $session = $this->getSmsConsentSession();
        $session->applyToUpstream(true, '+31612345678');

        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertSame('+31612345678', $this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testAppliesExplicitDeclineToUpstream(): void
    {
        $session = $this->getSmsConsentSession();
        $session->applyToUpstream(true, '+31612345678');
        $session->applyToUpstream(false, null);

        $this->assertFalse($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testRemovesTransactionalConsentFromUpstreamWhenNotAsked(): void
    {
        $session = $this->getSmsConsentSession();
        $session->applyToUpstream(true, null);
        $session->applyToUpstream(null, '');

        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
    }

    public function testClearRemovesAllConsent(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setTransactionalConsent(true);
        $session->setMarketingConsent(true);
        $session->setMarketingTelephone('+31612345678');
        $session->applyToUpstream(true, '+31612345678');
        $this->data->setData('other', 'value');

        $session->clear();

        $this->assertSame(['other' => 'value'], $this->data->getData());
    }

    private function getSmsConsentSession(): SmsConsentSession
    {
        $this->data = new DataObject();
        $checkoutSession = $this->getMockBuilder(CheckoutSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call', 'getData'])
            ->getMock();
        $checkoutSession->method('getData')->willReturnCallback(fn (string $key) => $this->data->getData($key));
        $checkoutSession->method('__call')->willReturnCallback(
            fn (string $method, array $arguments) => $this->data->$method(...$arguments)
        );

        return new SmsConsentSession($checkoutSession);
    }
}
