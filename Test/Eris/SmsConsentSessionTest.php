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
                $session->applyToUpstream($transactionalConsent, $telephone);

                $signedUp = $telephone !== null && $telephone !== '';
                $upstreamConsent = $data->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT);
                $upstreamTelephone = $data->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE);
                $upstreamTransactional = $data->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT);
                $this->assertSame($signedUp, $upstreamConsent);
                $this->assertSame($signedUp ? $telephone : null, $upstreamTelephone);
                $this->assertSame($transactionalConsent, $upstreamTransactional);
            }
        });
    }

    public function testClearAlwaysRemovesAllConsent(): void
    {
        $this->forAll(
            Generators::bool(),
            Generators::bool(),
            $this->characters('+', ...range('0', '9')),
            Generators::bool()
        )
            ->then(function (bool $transactional, bool $marketing, string $telephone, bool $applied): void {
                $data = new DataObject(['unrelated' => 'value']);
                $session = $this->getSmsConsentSession($data);
                $session->setTransactionalConsent($transactional);
                $session->setMarketingConsent($marketing);
                $session->setMarketingTelephone($telephone);
                if ($applied) {
                    $session->applyToUpstream($transactional, $telephone);
                }

                $session->clear();

                $this->assertSame(['unrelated' => 'value'], $data->getData());
                $this->assertFalse($session->getTransactionalConsent());
                $this->assertFalse($session->getMarketingConsent());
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
