<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Observer;

use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;

class ApplySmsConsentObserver implements ObserverInterface
{
    /**
     * @param SmsConsentSession $smsConsentSession
     */
    public function __construct(
        private readonly SmsConsentSession $smsConsentSession,
    ) {
    }

    /**
     * Hand the prepared SMS consent to Dotdigital right before the quote is submitted
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getData('quote');
        $quoteId = $quote instanceof Quote ? (int)$quote->getId() : 0;

        $this->smsConsentSession->applyToUpstream($quoteId);
    }
}
