<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingTelephone;

use Loki\Components\Component\ComponentRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class MarketingTelephoneRepository extends ComponentRepository
{
    /**
     * @inheritDoc
     */
    public function getValue(): mixed
    {
        return $this->getContext()->getSmsConsentSession()->getMarketingTelephone($this->getContext()->getQuoteId());
    }

    /**
     * @inheritDoc
     */
    public function saveValue(mixed $value): void
    {
        $context = $this->getContext();
        $telephone = is_scalar($value) ? $context->getMobileNumber()->normalize((string)$value) : '';
        $context->getSmsConsentSession()->setMarketingTelephone($context->getQuoteId(), $telephone);
    }

    /**
     * Prefill the mobile number known to Dotdigital, or else the phone number of the address
     *
     * @return mixed
     */
    public function getDefaultValue(): mixed
    {
        $context = $this->getContext();
        if ($context->getCustomerSession()->isLoggedIn()) {
            $storedMobileNumber = (string)$context->getMarketingConsent()->getStoredMobileNumber();
            if ($storedMobileNumber !== '') {
                return $storedMobileNumber;
            }
        }

        $quote = $context->getCheckoutState()->getQuote();

        return (string)$context->getConsentVisibility()->getAddress($quote)->getTelephone();
    }
}
