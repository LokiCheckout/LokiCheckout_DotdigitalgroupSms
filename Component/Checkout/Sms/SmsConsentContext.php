<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms;

use Dotdigitalgroup\Sms\ViewModel\Customer\Account\MarketingConsent;
use Loki\Components\Component\AbstractComponentContext;
use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\ConsentVisibility;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;

/**
 * @method SmsConsentConfig getSmsConsentConfig()
 * @method ConsentVisibility getConsentVisibility()
 * @method SmsConsentSession getSmsConsentSession()
 * @method MarketingConsent getMarketingConsent()
 * @mixin CheckoutContext
 */
class SmsConsentContext extends AbstractComponentContext
{
}
