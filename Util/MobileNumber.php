<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Util;

class MobileNumber
{
    private const INTERNATIONAL_PATTERN = '/^\+[1-9][0-9]{6,14}$/';
    private const LENIENT_PATTERN = '/^\+?[0-9]{7,15}$/';

    /**
     * Remove whitespace and common separators, and replace an international 00 prefix with a plus sign
     *
     * @param string $number
     * @return string
     */
    public function normalize(string $number): string
    {
        $number = (string)preg_replace('/[\s\-().\/]+/', '', $number);
        if (str_starts_with($number, '00')) {
            return '+' . substr($number, 2);
        }

        return $number;
    }

    /**
     * Check whether a number is valid, either in international E.164 format or in a lenient format
     *
     * @param string $number
     * @param bool $international
     * @return bool
     */
    public function isValid(string $number, bool $international): bool
    {
        $pattern = $international ? self::INTERNATIONAL_PATTERN : self::LENIENT_PATTERN;

        return (bool)preg_match($pattern, $this->normalize($number));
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

        return (string)__('Please enter a valid mobile number with 7 to 15 digits, for example 2025550123.');
    }

    /**
     * Get the instructions for entering a mobile number
     *
     * @param bool $international
     * @return string
     */
    public function getHint(bool $international): string
    {
        if ($international) {
            return (string)__('Include the country code, for example +14155550123.');
        }

        return '';
    }
}
