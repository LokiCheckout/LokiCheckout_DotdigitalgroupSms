<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Config;

use Dotdigitalgroup\Sms\Model\Config\Configuration;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SmsConsentConfigTest extends TestCase
{
    public function testNothingIsEnabledWhenSmsModuleIsDisabled(): void
    {
        $configuration = $this->createMock(Configuration::class);
        $configuration->method('isTransactionalConsentEnabled')->willReturn(true);
        $configuration->method('isSmsConsentCheckoutEnabled')->willReturn(true);
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(true);

        $config = new SmsConsentConfig($configuration, $scopeConfig, $this->getModuleManager(false));

        $this->assertFalse($config->isAvailable());
        $this->assertFalse($config->isTransactionalConsentEnabled(1));
        $this->assertFalse($config->isMarketingConsentEnabled(1));
    }

    public function testTransactionalConsent(): void
    {
        $configuration = $this->createMock(Configuration::class);
        $configuration->method('isTransactionalConsentEnabled')->with('2')->willReturn(true);
        $configuration->method('getTransactionalConsentText')->with('2')->willReturn('Text');
        $configuration->method('transactionalConsentApplicableCodes')->with('2')->willReturn(['US', 'ca']);

        $config = new SmsConsentConfig(
            $configuration,
            $this->createMock(ScopeConfigInterface::class),
            $this->getModuleManager(true)
        );

        $this->assertTrue($config->isTransactionalConsentEnabled(2));
        $this->assertSame('Text', $config->getTransactionalConsentText(2));
        $this->assertSame(['us', 'ca'], $config->getTransactionalConsentCountries(2));
    }

    public static function getMarketingCases(): array
    {
        return [
            'API and checkout consent enabled' => [true, true, true],
            'API disabled' => [false, true, false],
            'checkout consent disabled' => [true, false, false],
        ];
    }

    #[DataProvider('getMarketingCases')]
    public function testMarketingConsent(bool $apiEnabled, bool $checkoutEnabled, bool $expected): void
    {
        $configuration = $this->createMock(Configuration::class);
        $configuration->method('isSmsConsentCheckoutEnabled')->with(4)->willReturn($checkoutEnabled);
        $configuration->method('getSmsSignUpText')->with(4)->willReturn(null);
        $configuration->method('getSmsMarketingConsentText')->with(4)->willReturn('Consent');
        $configuration->method('isPhoneNumberValidationEnabled')->with(4)->willReturn(true);
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')
            ->with('connector_api_credentials/api/enabled', ScopeInterface::SCOPE_STORES, 4)
            ->willReturn($apiEnabled);

        $config = new SmsConsentConfig($configuration, $scopeConfig, $this->getModuleManager(true));

        $this->assertSame($expected, $config->isMarketingConsentEnabled(4));
        $this->assertSame('', $config->getMarketingSignUpText(4));
        $this->assertSame('Consent', $config->getMarketingConsentText(4));
        $this->assertTrue($config->isPhoneNumberValidationEnabled(4));
    }

    private function getModuleManager(bool $enabled): ModuleManager
    {
        $moduleManager = $this->createMock(ModuleManager::class);
        $moduleManager->method('isEnabled')->with('Dotdigitalgroup_Sms')->willReturn($enabled);

        return $moduleManager;
    }
}
