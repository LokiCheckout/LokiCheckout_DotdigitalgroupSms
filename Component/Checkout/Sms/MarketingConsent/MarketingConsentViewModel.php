<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingConsent;

use LokiCheckout\Core\Component\Base\Generic\CheckoutViewModel;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class MarketingConsentViewModel extends CheckoutViewModel
{
    /**
     * Only render the checkbox when SMS marketing is offered in the checkout
     *
     * @return bool
     */
    public function isAllowRendering(): bool
    {
        if (false === parent::isAllowRendering()) {
            return false;
        }

        $quote = $this->getContext()->getCheckoutState()->getQuote();

        return $this->getContext()->getConsentVisibility()->isMarketingConsentVisible($quote);
    }

    /**
     * @inheritDoc
     */
    public function getFieldLabel(): string
    {
        return 'SMS marketing';
    }

    /**
     * @inheritDoc
     */
    public function showFieldLabel(): bool
    {
        return false;
    }

    /**
     * Get the sign up text configured in Dotdigital
     *
     * @return string
     */
    public function getInputLabel(): string
    {
        $text = $this->getContext()->getSmsConsentConfig()->getMarketingSignUpText($this->getStoreId());
        $text = trim($text, " \f\n\r\t\v\x00");
        if ($text !== '') {
            return $text;
        }

        return 'Sign up for SMS marketing';
    }

    /**
     * Get the marketing consent text configured in Dotdigital
     *
     * @return string
     */
    public function getComment(): string
    {
        $text = $this->getContext()->getSmsConsentConfig()->getMarketingConsentText($this->getStoreId());

        return trim($text, " \f\n\r\t\v\x00");
    }

    /**
     * Get the store ID of the quote
     *
     * @return int
     */
    private function getStoreId(): int
    {
        return (int)$this->getContext()->getCheckoutState()->getQuote()->getStoreId();
    }
}
