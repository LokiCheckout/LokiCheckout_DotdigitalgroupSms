<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Model;

use Magento\Checkout\Model\Session as CheckoutSession;

class SmsConsentSession
{
    public const DRAFT = 'loki_checkout_dd_sms_consent';

    public const UPSTREAM_TRANSACTIONAL_CONSENT = 'dd_sms_transactional_consent_checkbox';
    public const UPSTREAM_MARKETING_CONSENT = 'dd_sms_marketing_consent_checkbox';
    public const UPSTREAM_MARKETING_TELEPHONE = 'dd_sms_marketing_consent_telephone';

    /**
     * @var array{quote_id: int, transactional: bool|null, telephone: string|null}|null
     */
    private ?array $pending = null;

    /**
     * @var bool
     */
    private bool $handedOver = false;

    /**
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
    ) {
    }

    /**
     * Get the transactional SMS consent that the shopper gave for a quote
     *
     * @param int $quoteId
     * @return bool
     */
    public function getTransactionalConsent(int $quoteId): bool
    {
        return true === $this->getDraft($quoteId)['transactional'];
    }

    /**
     * Save the transactional SMS consent of the shopper for a quote
     *
     * @param int $quoteId
     * @param bool $consent
     * @return void
     */
    public function setTransactionalConsent(int $quoteId, bool $consent): void
    {
        $this->setDraftValue($quoteId, 'transactional', $consent);
    }

    /**
     * Get the SMS marketing consent that the shopper gave for a quote
     *
     * @param int $quoteId
     * @return bool
     */
    public function getMarketingConsent(int $quoteId): bool
    {
        return true === $this->getDraft($quoteId)['marketing'];
    }

    /**
     * Save the SMS marketing consent of the shopper for a quote
     *
     * @param int $quoteId
     * @param bool $consent
     * @return void
     */
    public function setMarketingConsent(int $quoteId, bool $consent): void
    {
        $this->setDraftValue($quoteId, 'marketing', $consent);
    }

    /**
     * Get the mobile number for SMS marketing for a quote
     *
     * @param int $quoteId
     * @return string
     */
    public function getMarketingTelephone(int $quoteId): string
    {
        return (string)$this->getDraft($quoteId)['telephone'];
    }

    /**
     * Save the mobile number for SMS marketing for a quote
     *
     * @param int $quoteId
     * @param string $telephone
     * @return void
     */
    public function setMarketingTelephone(int $quoteId, string $telephone): void
    {
        $this->setDraftValue($quoteId, 'telephone', $telephone);
    }

    /**
     * Prepare the consent that is handed over to Dotdigital once the quote is submitted
     *
     * A transactional consent of null means that no consent was asked. A marketing telephone of null means that the
     * shopper did not sign up for SMS marketing.
     *
     * @param int $quoteId
     * @param bool|null $transactionalConsent
     * @param string|null $marketingTelephone
     * @return void
     */
    public function prepareUpstream(int $quoteId, ?bool $transactionalConsent, ?string $marketingTelephone): void
    {
        $this->pending = [
            'quote_id' => $quoteId,
            'transactional' => $transactionalConsent,
            'telephone' => $marketingTelephone === '' ? null : $marketingTelephone,
        ];
    }

    /**
     * Hand the prepared consent over to the Dotdigital SMS observers that run while the order is placed
     *
     * Nothing happens when the Loki Checkout did not prepare any consent in this request, so that other checkouts
     * keep handing over their own consent. Consent prepared for another quote is never handed over.
     *
     * @param int $quoteId
     * @return void
     */
    public function applyToUpstream(int $quoteId): void
    {
        $pending = $this->pending;
        if ($pending === null) {
            return;
        }

        $this->pending = null;
        $this->handedOver = true;
        $this->clearUpstream();

        if ($pending['quote_id'] !== $quoteId) {
            return;
        }

        if ($pending['transactional'] !== null) {
            $this->checkoutSession->setData(self::UPSTREAM_TRANSACTIONAL_CONSENT, $pending['transactional']);
        }

        if ($pending['telephone'] !== null) {
            $this->checkoutSession->setData(self::UPSTREAM_MARKETING_CONSENT, true);
            $this->checkoutSession->setData(self::UPSTREAM_MARKETING_TELEPHONE, $pending['telephone']);
        }
    }

    /**
     * Take back the consent handed over in this request, for instance because the order could not be placed
     *
     * The choices of the shopper are kept for a next attempt.
     *
     * @return void
     */
    public function revokeUpstream(): void
    {
        if (false === $this->handedOver) {
            return;
        }

        $this->handedOver = false;
        $this->clearUpstream();
    }

    /**
     * Remove the consent handed over to Dotdigital
     *
     * @return void
     */
    private function clearUpstream(): void
    {
        $this->checkoutSession->unsetData(self::UPSTREAM_TRANSACTIONAL_CONSENT);
        $this->checkoutSession->unsetData(self::UPSTREAM_MARKETING_CONSENT);
        $this->checkoutSession->unsetData(self::UPSTREAM_MARKETING_TELEPHONE);
    }

    /**
     * Remove all SMS consent from the session, so that it is not reused for a next order
     *
     * @return void
     */
    public function clear(): void
    {
        $this->pending = null;
        $this->handedOver = false;
        $this->checkoutSession->unsetData(self::DRAFT);
        $this->clearUpstream();
    }

    /**
     * Get the choices of the shopper, but only when they were made for the same quote
     *
     * @param int $quoteId
     * @return array{quote_id: int, transactional: bool|null, marketing: bool|null, telephone: string|null}
     */
    private function getDraft(int $quoteId): array
    {
        $empty = ['quote_id' => $quoteId, 'transactional' => null, 'marketing' => null, 'telephone' => null];
        $draft = $this->checkoutSession->getData(self::DRAFT);
        if (false === is_array($draft) || ($draft['quote_id'] ?? null) !== $quoteId) {
            return $empty;
        }

        return array_merge($empty, $draft);
    }

    /**
     * Save one choice of the shopper for a quote
     *
     * @param int $quoteId
     * @param string $key
     * @param bool|string $value
     * @return void
     */
    private function setDraftValue(int $quoteId, string $key, bool|string $value): void
    {
        $draft = $this->getDraft($quoteId);
        $draft[$key] = $value;
        $this->checkoutSession->setData(self::DRAFT, $draft);
    }
}
