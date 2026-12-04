<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingConsent;

use Loki\Components\Component\ComponentRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class MarketingConsentRepository extends ComponentRepository
{
    /**
     * @inheritDoc
     */
    public function getValue(): mixed
    {
        return $this->getContext()->getSmsConsentSession()->getMarketingConsent($this->getContext()->getQuoteId());
    }

    /**
     * @inheritDoc
     */
    public function saveValue(mixed $value): void
    {
        $consent = (bool)filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->getContext()->getSmsConsentSession()->setMarketingConsent($this->getContext()->getQuoteId(), $consent);
    }
}
