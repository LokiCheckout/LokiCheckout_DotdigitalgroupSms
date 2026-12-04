<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Validator\ValidatorInterface;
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
            return [$this->getErrorMessage(false)];
        }

        $value = (string)$value;
        if ($this->mobileNumber->normalize($value) === '') {
            return true;
        }

        $storeId = (int)$this->storeManager->getStore()->getId();
        $international = $this->config->isPhoneNumberValidationEnabled($storeId);
        if ($this->mobileNumber->isValid($value, $international)) {
            return true;
        }

        return [$this->getErrorMessage($international)];
    }

    /**
     * Get the error message for an invalid mobile number
     *
     * @param bool $international
     * @return string
     */
    public function getErrorMessage(bool $international): string
    {
        if ($international) {
            return (string)__('Please enter a valid mobile number in international format, for example +14155550123.');
        }

        return (string)__('Please enter a valid mobile number.');
    }
}
