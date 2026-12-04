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
}
