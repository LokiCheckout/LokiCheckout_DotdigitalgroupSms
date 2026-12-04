<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use Dotdigitalgroup\Email\Helper\Config as EmailConfig;
use Dotdigitalgroup\Sms\Model\Config\ConfigInterface;
use Dotdigitalgroup\Sms\Model\Config\Configuration;
use Dotdigitalgroup\Sms\Observer\Sales\CheckoutMarketingConsentObserver;
use Dotdigitalgroup\Sms\Observer\Sales\CheckoutTransactionalConsentObserver;
use Dotdigitalgroup\Sms\ViewModel\Customer\Account\MarketingConsent;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

class UpstreamContractTest extends TestCase
{
    use GetObjectManager;

    public static function getUpstreamMethods(): array
    {
        return [
            'transactional consent enabled' => [Configuration::class, 'isTransactionalConsentEnabled'],
            'transactional consent text' => [Configuration::class, 'getTransactionalConsentText'],
            'transactional consent countries' => [Configuration::class, 'transactionalConsentApplicableCodes'],
            'checkout consent enabled' => [Configuration::class, 'isSmsConsentCheckoutEnabled'],
            'sign up text' => [Configuration::class, 'getSmsSignUpText'],
            'marketing consent text' => [Configuration::class, 'getSmsMarketingConsentText'],
            'phone number validation' => [Configuration::class, 'isPhoneNumberValidationEnabled'],
            'stored mobile number' => [MarketingConsent::class, 'getStoredMobileNumber'],
        ];
    }

    #[DataProvider('getUpstreamMethods')]
    public function testUpstreamMethodIsPublic(string $className, string $methodName): void
    {
        $this->assertTrue(method_exists($className, $methodName), $className . '::' . $methodName . '() is missing');
        $this->assertTrue((new ReflectionMethod($className, $methodName))->isPublic());
    }

    public static function getObservers(): array
    {
        return [
            'marketing consent' => ['sales_order_place_after', CheckoutMarketingConsentObserver::class],
            'transactional consent' => ['sales_order_save_commit_after', CheckoutTransactionalConsentObserver::class],
        ];
    }

    #[DataProvider('getObservers')]
    public function testUpstreamObserverIsRegistered(string $eventName, string $observerClass): void
    {
        $observerClasses = array_column($this->om()->get(EventConfig::class)->getObservers($eventName), 'instance');

        $this->assertContains($observerClass, $observerClasses);
    }

    public static function getSessionKeys(): array
    {
        return [
            'marketing consent' => [
                CheckoutMarketingConsentObserver::class,
                SmsConsentSession::UPSTREAM_MARKETING_CONSENT
            ],
            'marketing telephone' => [
                CheckoutMarketingConsentObserver::class,
                SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE
            ],
            'transactional consent' => [
                CheckoutTransactionalConsentObserver::class,
                SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT
            ],
        ];
    }

    #[DataProvider('getSessionKeys')]
    public function testUpstreamObserverReadsSessionKey(string $observerClass, string $sessionKey): void
    {
        $fileName = (string)(new ReflectionClass($observerClass))->getFileName();

        $this->assertStringContainsString("'" . $sessionKey . "'", (string)file_get_contents($fileName));
    }

    public function testUpstreamConfigPaths(): void
    {
        $this->assertSame('connector_api_credentials/api/enabled', EmailConfig::XML_PATH_CONNECTOR_API_ENABLED);
        $this->assertSame(
            'connector_consent/sms/checkout_enabled',
            ConfigInterface::XML_PATH_CONSENT_SMS_CHECKOUT_ENABLED
        );
        $this->assertSame(
            'transactional_sms/consent/enabled',
            ConfigInterface::XML_PATH_TRANSACTIONAL_SMS_CONSENT_ENABLED
        );
        $this->assertSame(
            'transactional_sms/sms_settings/phone_number_validation',
            ConfigInterface::XML_PATH_SMS_PHONE_NUMBER_VALIDATION
        );
    }

    public function testUpstreamTransactionalConsentCountries(): void
    {
        $this->assertContains('us', $this->om()->get(Configuration::class)->transactionalConsentApplicableCodes('1'));
    }
}
