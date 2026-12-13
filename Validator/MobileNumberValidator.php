<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Validator\ValidatorInterface;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use Magento\Store\Model\StoreManagerInterface;

class MobileNumberValidator implements ValidatorInterface
{
    /**
     * @param SmsConsentConfig $config
     * @param MobileNumber $mobileNumber
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly SmsConsentConfig $config,
        private readonly MobileNumber $mobileNumber,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * Validate a mobile number for SMS marketing; an empty value is handled by the required check of the field
     *
     * @param mixed $value
     * @param ComponentInterface|null $component
     * @return bool|array
     */
    public function validate(mixed $value, ?ComponentInterface $component = null): bool|array
    {
        if ($value === null) {
            return true;
        }

        if (false === is_string($value) && false === is_int($value)) {
            return [$this->mobileNumber->getErrorMessage(false)];
        }

        $value = (string)$value;
        if ($this->mobileNumber->normalize($value) === '') {
            return true;
        }

        $context = $component?->getContext();
        $storeId = $context instanceof SmsConsentContext
            ? (int)$context->getCheckoutState()->getQuote()->getStoreId()
            : (int)$this->storeManager->getStore()->getId();
        $international = $this->config->isPhoneNumberValidationEnabled($storeId);
        if ($this->mobileNumber->isValid($value, $international)) {
            return true;
        }

        return [$this->mobileNumber->getErrorMessage($international)];
    }
}
