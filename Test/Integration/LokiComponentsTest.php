<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use Dotdigitalgroup\Sms\ViewModel\Customer\Account\MarketingConsent;
use Loki\Components\Component\ComponentRegistry;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingConsent\MarketingConsentRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingConsent\MarketingConsentViewModel;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingTelephone\MarketingTelephoneRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingTelephone\MarketingTelephoneViewModel;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\TransactionalConsent\TransactionalConsentRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\TransactionalConsent\TransactionalConsentViewModel;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\ConsentVisibility;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

#[AppArea('frontend')]
class LokiComponentsTest extends TestCase
{
    use GetObjectManager;

    private const TRANSACTIONAL_CONSENT = 'loki-checkout.dotdigital-sms.transactional-consent';
    private const MARKETING_CONSENT = 'loki-checkout.dotdigital-sms.marketing-consent';
    private const MARKETING_TELEPHONE = 'loki-checkout.dotdigital-sms.marketing-telephone';

    public static function getComponents(): array
    {
        return [
            'transactional consent' => [
                self::TRANSACTIONAL_CONSENT,
                TransactionalConsentViewModel::class,
                TransactionalConsentRepository::class,
            ],
            'marketing consent' => [
                self::MARKETING_CONSENT,
                MarketingConsentViewModel::class,
                MarketingConsentRepository::class,
            ],
            'marketing telephone' => [
                self::MARKETING_TELEPHONE,
                MarketingTelephoneViewModel::class,
                MarketingTelephoneRepository::class,
            ],
        ];
    }

    #[DataProvider('getComponents')]
    public function testComponentIsRegistered(string $name, string $viewModelClass, string $repositoryClass): void
    {
        $component = $this->getComponentRegistry()->getComponentByName($name);

        $this->assertInstanceOf($viewModelClass, $component->getViewModel());
        $this->assertInstanceOf($repositoryClass, $component->getRepository());
        $this->assertInstanceOf(SmsConsentContext::class, $component->getContext());
    }

    public function testContextProvidesDependencies(): void
    {
        $context = $this->getComponentRegistry()->getComponentByName(self::MARKETING_TELEPHONE)->getContext();
        $this->assertInstanceOf(SmsConsentContext::class, $context);
        /** @var SmsConsentContext $context */

        $this->assertInstanceOf(SmsConsentConfig::class, $context->getSmsConsentConfig());
        $this->assertInstanceOf(ConsentVisibility::class, $context->getConsentVisibility());
        $this->assertInstanceOf(SmsConsentSession::class, $context->getSmsConsentSession());
        $this->assertInstanceOf(MarketingConsent::class, $context->getMarketingConsent());
    }

    public function testMobileNumberIsValidated(): void
    {
        $component = $this->getComponentRegistry()->getComponentByName(self::MARKETING_TELEPHONE);

        $this->assertContains('dotdigital_sms_mobile_number', $component->getValidators());
    }

    public static function getTargets(): array
    {
        return [
            'marketing consent shows the mobile number' => [self::MARKETING_CONSENT, [self::MARKETING_TELEPHONE]],
            'shipping country' => ['loki-checkout.shipping.address.country_id', [self::TRANSACTIONAL_CONSENT]],
            'billing country' => ['loki-checkout.billing.address.country_id', [self::TRANSACTIONAL_CONSENT]],
            'shipping address select' => [
                'loki-checkout.shipping.address.select',
                [self::TRANSACTIONAL_CONSENT, self::MARKETING_CONSENT, self::MARKETING_TELEPHONE],
            ],
            'billing address select' => [
                'loki-checkout.billing.address.select',
                [self::TRANSACTIONAL_CONSENT, self::MARKETING_CONSENT, self::MARKETING_TELEPHONE],
            ],
        ];
    }

    #[DataProvider('getTargets')]
    public function testComponentRefreshesSmsConsent(string $name, array $expectedTargets): void
    {
        $targets = $this->getComponentRegistry()->getComponentByName($name)->getTargets();

        foreach ($expectedTargets as $expectedTarget) {
            $this->assertContains($expectedTarget, $targets);
        }
    }

    private function getComponentRegistry(): ComponentRegistry
    {
        return $this->om()->get(ComponentRegistry::class);
    }
}
