<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Step\FinalStep\Task;

use Loki\Components\Exception\RedirectException;
use LokiCheckout\Core\Step\FinalStep\Task\TaskInterface;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\ConsentVisibility;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use LokiCheckout\DotdigitalgroupSms\Validator\MobileNumberValidator;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlFactory;
use Magento\Quote\Model\Quote;

class SmsConsentTask implements TaskInterface
{
    /**
     * @param SmsConsentConfig $config
     * @param ConsentVisibility $consentVisibility
     * @param SmsConsentSession $smsConsentSession
     * @param MobileNumber $mobileNumber
     * @param MobileNumberValidator $mobileNumberValidator
     * @param ManagerInterface $messageManager
     * @param UrlFactory $urlFactory
     */
    public function __construct(
        private readonly SmsConsentConfig $config,
        private readonly ConsentVisibility $consentVisibility,
        private readonly SmsConsentSession $smsConsentSession,
        private readonly MobileNumber $mobileNumber,
        private readonly MobileNumberValidator $mobileNumberValidator,
        private readonly ManagerInterface $messageManager,
        private readonly UrlFactory $urlFactory,
    ) {
    }

    /**
     * Hand the SMS consent of the shopper over to the Dotdigital SMS observers
     *
     * @param Quote $quote
     * @return void
     * @throws RedirectException
     */
    public function beforePlaceOrder(Quote $quote): void
    {
        if (false === $this->config->isAvailable()) {
            return;
        }

        $transactionalConsent = null;
        if ($this->consentVisibility->isTransactionalConsentVisible($quote)) {
            $transactionalConsent = $this->smsConsentSession->getTransactionalConsent();
        }

        $marketingTelephone = null;
        if ($this->consentVisibility->isMarketingConsentVisible($quote)
            && $this->smsConsentSession->getMarketingConsent()) {
            $marketingTelephone = $this->getValidMarketingTelephone((int)$quote->getStoreId());
        }

        $this->smsConsentSession->applyToUpstream($transactionalConsent, $marketingTelephone);
    }

    /**
     * Remove the SMS consent from the session, so that it is not reused for a next order
     *
     * @param int $orderId
     * @return void
     */
    public function afterPlaceOrder(int $orderId): void
    {
        $this->smsConsentSession->clear();
    }

    /**
     * Get the normalized mobile number for SMS marketing, or stop placing the order when it is not valid
     *
     * @param int $storeId
     * @return string
     * @throws RedirectException
     */
    private function getValidMarketingTelephone(int $storeId): string
    {
        $telephone = $this->mobileNumber->normalize($this->smsConsentSession->getMarketingTelephone());
        if ($telephone === '') {
            $this->stop((string)__('Please enter your mobile number to sign up for SMS marketing.'));
        }

        $international = $this->config->isPhoneNumberValidationEnabled($storeId);
        if (false === $this->mobileNumber->isValid($telephone, $international)) {
            $this->stop($this->mobileNumberValidator->getErrorMessage($international));
        }

        return $telephone;
    }

    /**
     * Stop placing the order and return the shopper to the checkout with an error
     *
     * @param string $message
     * @return void
     * @throws RedirectException
     */
    private function stop(string $message): void
    {
        $this->messageManager->addErrorMessage($message);

        throw (new RedirectException($message))->setUrl($this->urlFactory->create()->getUrl('checkout'));
    }
}
