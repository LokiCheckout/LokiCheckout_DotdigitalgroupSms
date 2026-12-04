<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingTelephone;

use Loki\Components\Attribute\JsProperty;
use LokiCheckout\Core\Component\Base\Generic\CheckoutViewModel;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;

/**
 * @method SmsConsentContext getContext()
 */
class MarketingTelephoneViewModel extends CheckoutViewModel
{
    /**
     * Only render the mobile number when the shopper signs up for SMS marketing
     *
     * @return bool
     */
    public function isAllowRendering(): bool
    {
        if (false === parent::isAllowRendering()) {
            return false;
        }

        $quote = $this->getContext()->getCheckoutState()->getQuote();
        if (false === $this->getContext()->getConsentVisibility()->isMarketingConsentVisible($quote)) {
            return false;
        }

        return $this->getContext()->getSmsConsentSession()->getMarketingConsent((int)$quote->getId());
    }

    /**
     * Validate the mobile number before the order is placed, also when the field is outside of a step
     *
     * @return string
     */
    #[JsProperty(name: 'step')]
    public function getStep(): string
    {
        $step = parent::getStep();
        if ($step !== 'none') {
            return $step;
        }

        return $this->getContext()->getStepNavigator()->getLastStep()->getCode();
    }

    /**
     * Explain the expected format of the mobile number before it is entered
     *
     * @return string
     */
    public function getComment(): string
    {
        $context = $this->getContext();
        $storeId = (int)$context->getCheckoutState()->getQuote()->getStoreId();
        $international = $context->getSmsConsentConfig()->isPhoneNumberValidationEnabled($storeId);

        return $context->getMobileNumber()->getHint($international);
    }
}
