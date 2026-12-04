<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Model;

use Magento\Checkout\Model\Session as CheckoutSession;

class SmsConsentSession
{
    public const TRANSACTIONAL_CONSENT = 'loki_checkout_dd_sms_transactional_consent';
    public const MARKETING_CONSENT = 'loki_checkout_dd_sms_marketing_consent';
    public const MARKETING_TELEPHONE = 'loki_checkout_dd_sms_marketing_telephone';

    public const UPSTREAM_TRANSACTIONAL_CONSENT = 'dd_sms_transactional_consent_checkbox';
    public const UPSTREAM_MARKETING_CONSENT = 'dd_sms_marketing_consent_checkbox';
    public const UPSTREAM_MARKETING_TELEPHONE = 'dd_sms_marketing_consent_telephone';

    /**
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
    ) {
    }

    /**
     * Get the transactional SMS consent of the shopper
     *
     * @return bool
     */
    public function getTransactionalConsent(): bool
    {
        return true === $this->checkoutSession->getData(self::TRANSACTIONAL_CONSENT);
    }

    /**
     * Save the transactional SMS consent of the shopper
     *
     * @param bool $consent
     * @return void
     */
    public function setTransactionalConsent(bool $consent): void
    {
        $this->checkoutSession->setData(self::TRANSACTIONAL_CONSENT, $consent);
    }

    /**
     * Get the SMS marketing consent of the shopper
     *
     * @return bool
     */
    public function getMarketingConsent(): bool
    {
        return true === $this->checkoutSession->getData(self::MARKETING_CONSENT);
    }

    /**
     * Save the SMS marketing consent of the shopper
     *
     * @param bool $consent
     * @return void
     */
    public function setMarketingConsent(bool $consent): void
    {
        $this->checkoutSession->setData(self::MARKETING_CONSENT, $consent);
    }

    /**
     * Get the mobile number for SMS marketing
     *
     * @return string
     */
    public function getMarketingTelephone(): string
    {
        return (string)$this->checkoutSession->getData(self::MARKETING_TELEPHONE);
    }

    /**
     * Save the mobile number for SMS marketing
     *
     * @param string $telephone
     * @return void
     */
    public function setMarketingTelephone(string $telephone): void
    {
        $this->checkoutSession->setData(self::MARKETING_TELEPHONE, $telephone);
    }

    /**
     * Hand the consent over to the Dotdigital SMS observers that run while the order is placed
     *
     * A transactional consent of null means that no consent was asked. A marketing telephone of null means that the
     * shopper did not sign up for SMS marketing.
     *
     * @param bool|null $transactionalConsent
     * @param string|null $marketingTelephone
     * @return void
     */
    public function applyToUpstream(?bool $transactionalConsent, ?string $marketingTelephone): void
    {
        if ($transactionalConsent === null) {
            $this->checkoutSession->unsetData(self::UPSTREAM_TRANSACTIONAL_CONSENT);
        } else {
            $this->checkoutSession->setData(self::UPSTREAM_TRANSACTIONAL_CONSENT, $transactionalConsent);
        }

        if ($marketingTelephone === null || $marketingTelephone === '') {
            $this->checkoutSession->setData(self::UPSTREAM_MARKETING_CONSENT, false);
            $this->checkoutSession->unsetData(self::UPSTREAM_MARKETING_TELEPHONE);
            return;
        }

        $this->checkoutSession->setData(self::UPSTREAM_MARKETING_CONSENT, true);
        $this->checkoutSession->setData(self::UPSTREAM_MARKETING_TELEPHONE, $marketingTelephone);
    }

    /**
     * Remove all SMS consent from the session, so that it is not reused for a next order
     *
     * @return void
     */
    public function clear(): void
    {
        foreach ($this->getAllKeys() as $key) {
            $this->checkoutSession->unsetData($key);
        }
    }

    /**
     * Get all session keys
     *
     * @return string[]
     */
    private function getAllKeys(): array
    {
        return [
            self::TRANSACTIONAL_CONSENT,
            self::MARKETING_CONSENT,
            self::MARKETING_TELEPHONE,
            self::UPSTREAM_TRANSACTIONAL_CONSENT,
            self::UPSTREAM_MARKETING_CONSENT,
            self::UPSTREAM_MARKETING_TELEPHONE,
        ];
    }
}
