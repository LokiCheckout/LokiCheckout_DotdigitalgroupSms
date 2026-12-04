<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms;

use Dotdigitalgroup\Sms\ViewModel\Customer\Account\MarketingConsent;
use Loki\Components\Component\AbstractComponentContext;
use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\ConsentVisibility;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;

/**
 * @method SmsConsentConfig getSmsConsentConfig()
 * @method ConsentVisibility getConsentVisibility()
 * @method SmsConsentSession getSmsConsentSession()
 * @method MarketingConsent getMarketingConsent()
 * @method MobileNumber getMobileNumber()
 * @mixin CheckoutContext
 */
class SmsConsentContext extends AbstractComponentContext
{
    /**
     * Get the ID of the quote in the checkout
     *
     * @return int
     */
    public function getQuoteId(): int
    {
        return (int)$this->getCheckoutState()->getQuote()->getId();
    }
}
