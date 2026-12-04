<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\TransactionalConsent;

use Loki\Components\Component\ComponentRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class TransactionalConsentRepository extends ComponentRepository
{
    /**
     * @inheritDoc
     */
    public function getValue(): mixed
    {
        return $this->getContext()->getSmsConsentSession()->getTransactionalConsent();
    }

    /**
     * @inheritDoc
     */
    public function saveValue(mixed $value): void
    {
        $consent = (bool)filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->getContext()->getSmsConsentSession()->setTransactionalConsent($consent);
    }
}
