<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\TransactionalConsent;

use LokiCheckout\Core\Component\Base\Generic\CheckoutViewModel;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class TransactionalConsentViewModel extends CheckoutViewModel
{
    /**
     * Only render the checkbox when the address requires transactional SMS consent
     *
     * @return bool
     */
    public function isAllowRendering(): bool
    {
        if (false === parent::isAllowRendering()) {
            return false;
        }

        $quote = $this->getContext()->getCheckoutState()->getQuote();

        return $this->getContext()->getConsentVisibility()->isTransactionalConsentVisible($quote);
    }

    /**
     * @inheritDoc
     */
    public function getFieldLabel(): string
    {
        return 'Transactional SMS consent';
    }

    /**
     * @inheritDoc
     */
    public function showFieldLabel(): bool
    {
        return false;
    }

    /**
     * Get the consent text configured in Dotdigital
     *
     * @return string
     */
    public function getInputLabel(): string
    {
        $storeId = (int)$this->getContext()->getCheckoutState()->getQuote()->getStoreId();
        $text = $this->getContext()->getSmsConsentConfig()->getTransactionalConsentText($storeId);
        $text = trim($text, " \f\n\r\t\v\x00");
        if ($text !== '') {
            return $text;
        }

        return 'I agree to receive SMS messages about my order.';
    }
}
