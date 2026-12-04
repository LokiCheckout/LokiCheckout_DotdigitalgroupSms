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

        $this->assertFalse($session->getTransactionalConsent(1));
        $this->assertFalse($session->getMarketingConsent(1));
        $this->assertSame('', $session->getMarketingTelephone(1));
    }

    public function testStoresChoicesPerQuote(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setTransactionalConsent(1, true);
        $session->setMarketingConsent(1, true);
        $session->setMarketingTelephone(1, '+31612345678');

        $this->assertTrue($session->getTransactionalConsent(1));
        $this->assertTrue($session->getMarketingConsent(1));
        $this->assertSame('+31612345678', $session->getMarketingTelephone(1));
    }

    public function testChoicesForAnotherQuoteAreIgnored(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setTransactionalConsent(1, true);
        $session->setMarketingConsent(1, true);
        $session->setMarketingTelephone(1, '+31612345678');

        $this->assertFalse($session->getTransactionalConsent(2));
        $this->assertFalse($session->getMarketingConsent(2));
        $this->assertSame('', $session->getMarketingTelephone(2));

        $session->setMarketingConsent(2, true);
        $this->assertTrue($session->getMarketingConsent(2));
        $this->assertFalse($session->getTransactionalConsent(2));
        $this->assertFalse($session->getMarketingConsent(1));
    }

    public function testOnlyTrueIsConsent(): void
    {
        $session = $this->getSmsConsentSession();
        $this->data->setData(SmsConsentSession::DRAFT, ['quote_id' => 1, 'transactional' => '1', 'marketing' => 1]);

        $this->assertFalse($session->getTransactionalConsent(1));
        $this->assertFalse($session->getMarketingConsent(1));
    }

    public function testHandsPreparedConsentOverToUpstream(): void
    {
        $session = $this->getSmsConsentSession();
        $session->prepareUpstream(1, true, '+31612345678');
        $session->applyToUpstream(1);

        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertSame('+31612345678', $this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testHandsExplicitDeclineOverToUpstream(): void
    {
        $session = $this->getSmsConsentSession();
        $this->setUpstream(true, true, '+31612345678');
        $session->prepareUpstream(1, false, null);
        $session->applyToUpstream(1);

        $this->assertFalse($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testRemovesConsentThatWasNotAsked(): void
    {
        $session = $this->getSmsConsentSession();
        $this->setUpstream(true, true, '+31612345678');
        $session->prepareUpstream(1, null, '');
        $session->applyToUpstream(1);

        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testDoesNotHandOverConsentPreparedForAnotherQuote(): void
    {
        $session = $this->getSmsConsentSession();
        $session->prepareUpstream(1, true, '+31612345678');
        $session->applyToUpstream(2);

        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testLeavesConsentOfOtherCheckoutsAloneWhenNothingWasPrepared(): void
    {
        $session = $this->getSmsConsentSession();
        $this->setUpstream(true, true, '+31612345678');

        $session->applyToUpstream(1);
        $session->revokeUpstream();

        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertSame('+31612345678', $this->data->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    public function testPreparedConsentIsHandedOverOnlyOnce(): void
    {
        $session = $this->getSmsConsentSession();
        $session->prepareUpstream(1, true, null);
        $session->applyToUpstream(1);
        $this->data->unsetData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT);

        $session->applyToUpstream(1);

        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
    }

    public function testRevokeRemovesHandedOverConsentButKeepsChoices(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setMarketingConsent(1, true);
        $session->prepareUpstream(1, true, '+31612345678');
        $session->applyToUpstream(1);

        $session->revokeUpstream();

        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertFalse($this->data->hasData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
        $this->assertTrue($session->getMarketingConsent(1));
    }

    public function testRevokesOnlyOnce(): void
    {
        $session = $this->getSmsConsentSession();
        $session->prepareUpstream(1, true, null);
        $session->applyToUpstream(1);
        $session->revokeUpstream();
        $this->setUpstream(true, true, '+31612345678');

        $session->revokeUpstream();

        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
    }

    public function testClearForgetsThatConsentWasHandedOver(): void
    {
        $session = $this->getSmsConsentSession();
        $session->prepareUpstream(1, true, null);
        $session->applyToUpstream(1);
        $session->clear();
        $this->setUpstream(true, true, '+31612345678');

        $session->revokeUpstream();

        $this->assertTrue($this->data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
    }

    public function testIncompleteDraftFallsBackToDefaults(): void
    {
        $session = $this->getSmsConsentSession();
        $this->data->setData(SmsConsentSession::DRAFT, ['quote_id' => 1, 'marketing' => true]);

        $this->assertTrue($session->getMarketingConsent(1));
        $this->assertFalse($session->getTransactionalConsent(1));
        $this->assertSame('', $session->getMarketingTelephone(1));
    }

    public function testClearRemovesAllConsent(): void
    {
        $session = $this->getSmsConsentSession();
        $session->setTransactionalConsent(1, true);
        $session->setMarketingConsent(1, true);
        $session->setMarketingTelephone(1, '+31612345678');
        $session->prepareUpstream(1, true, '+31612345678');
        $session->applyToUpstream(1);
        $session->prepareUpstream(1, true, '+31612345678');
        $this->data->setData('other', 'value');

        $session->clear();
        $session->applyToUpstream(1);

        $this->assertSame(['other' => 'value'], $this->data->getData());
    }

    private function setUpstream(bool $transactional, bool $marketing, string $telephone): void
    {
        $this->data->setData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT, $transactional);
        $this->data->setData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT, $marketing);
        $this->data->setData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE, $telephone);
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
