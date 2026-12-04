<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Observer;

use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class ClearUpstreamSmsConsentObserver implements ObserverInterface
{
    /**
     * @param SmsConsentSession $smsConsentSession
     */
    public function __construct(
        private readonly SmsConsentSession $smsConsentSession,
    ) {
    }

    /**
     * Do not leave consent for Dotdigital behind when the quote could not be submitted
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->smsConsentSession->revokeUpstream();
    }
}
