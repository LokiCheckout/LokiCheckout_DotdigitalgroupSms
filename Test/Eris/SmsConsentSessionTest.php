<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Eris;

use Composer\InstalledVersions;
use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

class SmsConsentSessionTest extends TestCase
{
    use TestTrait;

    public function testUpstreamMarketingConsentOnlyFollowsAMobileNumber(): void
    {
        $this->forAll(
            Generators::vector(5, Generators::oneOf(Generators::constant(null), Generators::bool())),
            Generators::vector(
                5,
                Generators::oneOf(Generators::constant(null), $this->characters('+', ...range('0', '9')))
            )
        )->then(function (array $transactionalChoices, array $telephones): void {
            $data = new DataObject();
            $session = $this->getSmsConsentSession($data);

            foreach ($transactionalChoices as $index => $transactionalConsent) {
                $telephone = $telephones[$index];
                $session->prepareUpstream(7, $transactionalConsent, $telephone);
                $session->applyToUpstream(7);

                $signedUp = $telephone !== null && $telephone !== '';
                $upstreamConsent = $data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT);
                $upstreamTelephone = $data->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE);
                $upstreamTransactional = $data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT);
                $this->assertSame($signedUp ? true : null, $upstreamConsent);
                $this->assertSame($signedUp ? $telephone : null, $upstreamTelephone);
                $this->assertSame($transactionalConsent, $upstreamTransactional);
            }
        });
    }

    public function testChoicesNeverCrossQuotes(): void
    {
        $this->forAll(
            Generators::choose(1, 1000),
            Generators::choose(1, 1000),
            Generators::bool(),
            Generators::bool(),
            $this->characters('+', ...range('0', '9'))
        )->then(function (
            int $quoteId,
            int $otherQuoteId,
            bool $transactional,
            bool $marketing,
            string $telephone
        ): void {
            if ($quoteId === $otherQuoteId) {
                return;
            }

            $session = $this->getSmsConsentSession(new DataObject());
            $session->setTransactionalConsent($quoteId, $transactional);
            $session->setMarketingConsent($quoteId, $marketing);
            $session->setMarketingTelephone($quoteId, $telephone);

            $this->assertFalse($session->getTransactionalConsent($otherQuoteId));
            $this->assertFalse($session->getMarketingConsent($otherQuoteId));
            $this->assertSame('', $session->getMarketingTelephone($otherQuoteId));
            $this->assertSame($transactional, $session->getTransactionalConsent($quoteId));
            $this->assertSame($marketing, $session->getMarketingConsent($quoteId));
            $this->assertSame($telephone, $session->getMarketingTelephone($quoteId));
        });
    }

    public function testClearAlwaysRemovesAllConsent(): void
    {
        $this->forAll(
            Generators::bool(),
            Generators::bool(),
            $this->characters('+', ...range('0', '9')),
            Generators::bool()
        )->then(function (bool $transactional, bool $marketing, string $telephone, bool $handedOver): void {
            $data = new DataObject(['unrelated' => 'value']);
            $session = $this->getSmsConsentSession($data);
            $session->setTransactionalConsent(3, $transactional);
            $session->setMarketingConsent(3, $marketing);
            $session->setMarketingTelephone(3, $telephone);
            $session->prepareUpstream(3, $transactional, $telephone);
            if ($handedOver) {
                $session->applyToUpstream(3);
            }

            $session->clear();
            $session->applyToUpstream(3);

            $this->assertSame(['unrelated' => 'value'], $data->getData());
            $this->assertFalse($session->getTransactionalConsent(3));
            $this->assertFalse($session->getMarketingConsent(3));
        });
    }

    private function getSmsConsentSession(DataObject $data): SmsConsentSession
    {
        if (!class_exists(CheckoutSession::class)) {
            $rootPath = InstalledVersions::getRootPackage()['install_path'];
            require_once $rootPath . '/dev/tests/unit/framework/bootstrap.php';
        }

        $checkoutSession = $this->getMockBuilder(CheckoutSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call', 'getData'])
            ->getMock();
        $checkoutSession->method('getData')->willReturnCallback(fn (string $key) => $data->getData($key));
        $checkoutSession->method('__call')->willReturnCallback(
            fn (string $method, array $arguments) => $data->$method(...$arguments)
        );

        return new SmsConsentSession($checkoutSession);
    }

    private function characters(string ...$characters): \Eris\Generator
    {
        return Generators::map(
            fn (array $values): string => implode('', $values),
            Generators::seq(Generators::elements(...$characters))
        );
    }
}
