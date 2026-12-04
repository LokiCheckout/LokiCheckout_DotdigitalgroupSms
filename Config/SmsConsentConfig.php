<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Config;

use Dotdigitalgroup\Email\Helper\Config as EmailConfig;
use Dotdigitalgroup\Sms\Model\Config\Configuration;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Store\Model\ScopeInterface;

class SmsConsentConfig
{
    public const SMS_MODULE = 'Dotdigitalgroup_Sms';

    /**
     * @param Configuration $configuration
     * @param ScopeConfigInterface $scopeConfig
     * @param ModuleManager $moduleManager
     */
    public function __construct(
        private readonly Configuration $configuration,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ModuleManager $moduleManager,
    ) {
    }

    /**
     * Check whether the Dotdigital SMS module is enabled
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->moduleManager->isEnabled(self::SMS_MODULE);
    }

    /**
     * Check whether transactional SMS consent is enabled
     *
     * @param int $storeId
     * @return bool
     */
    public function isTransactionalConsentEnabled(int $storeId): bool
    {
        return $this->isAvailable() && $this->configuration->isTransactionalConsentEnabled((string)$storeId);
    }

    /**
     * Get the transactional SMS consent text
     *
     * @param int $storeId
     * @return string
     */
    public function getTransactionalConsentText(int $storeId): string
    {
        return $this->configuration->getTransactionalConsentText((string)$storeId);
    }

    /**
     * Get the lowercase ISO codes of the countries that require transactional SMS consent
     *
     * @param int $storeId
     * @return string[]
     */
    public function getTransactionalConsentCountries(int $storeId): array
    {
        $countries = $this->configuration->transactionalConsentApplicableCodes((string)$storeId);

        return array_map(fn ($country) => strtolower((string)$country), $countries);
    }

    /**
     * Check whether SMS marketing consent is enabled in the checkout
     *
     * @param int $storeId
     * @return bool
     */
    public function isMarketingConsentEnabled(int $storeId): bool
    {
        if (false === $this->isAvailable()) {
            return false;
        }

        $apiEnabled = $this->scopeConfig->isSetFlag(
            EmailConfig::XML_PATH_CONNECTOR_API_ENABLED,
            ScopeInterface::SCOPE_STORES,
            $storeId
        );

        return $apiEnabled && $this->configuration->isSmsConsentCheckoutEnabled($storeId);
    }

    /**
     * Get the SMS marketing sign up text
     *
     * @param int $storeId
     * @return string
     */
    public function getMarketingSignUpText(int $storeId): string
    {
        return (string)$this->configuration->getSmsSignUpText($storeId);
    }

    /**
     * Get the SMS marketing consent text
     *
     * @param int $storeId
     * @return string
     */
    public function getMarketingConsentText(int $storeId): string
    {
        return $this->configuration->getSmsMarketingConsentText($storeId);
    }

    /**
     * Check whether mobile numbers need to be in international format
     *
     * @param int $storeId
     * @return bool
     */
    public function isPhoneNumberValidationEnabled(int $storeId): bool
    {
        return (bool)$this->configuration->isPhoneNumberValidationEnabled($storeId);
    }
}
