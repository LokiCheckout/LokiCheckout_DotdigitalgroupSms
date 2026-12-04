<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Model;

use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;

class ConsentVisibility
{
    /**
     * @param SmsConsentConfig $config
     */
    public function __construct(
        private readonly SmsConsentConfig $config,
    ) {
    }

    /**
     * Check whether the shopper should be asked for transactional SMS consent
     *
     * @param Quote $quote
     * @return bool
     */
    public function isTransactionalConsentVisible(Quote $quote): bool
    {
        $storeId = (int)$quote->getStoreId();
        if (false === $this->config->isTransactionalConsentEnabled($storeId)) {
            return false;
        }

        $countryId = strtolower((string)$this->getAddress($quote)->getCountryId());
        if ($countryId === '') {
            return false;
        }

        return in_array($countryId, $this->config->getTransactionalConsentCountries($storeId), true);
    }

    /**
     * Check whether the shopper should be offered SMS marketing, like in the Dotdigital checkout integrations
     *
     * @param Quote $quote
     * @return bool
     */
    public function isMarketingConsentVisible(Quote $quote): bool
    {
        if (false === $this->config->isMarketingConsentEnabled((int)$quote->getStoreId())) {
            return false;
        }

        return empty($this->getAddress($quote)->getCustomerAddressId());
    }

    /**
     * Get the address that determines the consent: the shipping address, or the billing address for virtual carts
     *
     * @param Quote $quote
     * @return Address
     */
    public function getAddress(Quote $quote): Address
    {
        return $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
    }
}
