<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Util;

use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MobileNumberTest extends TestCase
{
    public static function getNormalizedNumbers(): array
    {
        return [
            'already normalized' => ['+31612345678', '+31612345678'],
            'surrounding whitespace' => ["  +31612345678\t\n", '+31612345678'],
            'spaces' => ['+31 6 1234 5678', '+31612345678'],
            'dashes, dots and slashes' => ['+1-415.555/0123', '+14155550123'],
            'parentheses' => ['+1 (415) 555-0123', '+14155550123'],
            'international 00 prefix' => ['0031 6 12345678', '+31612345678'],
            'national number' => ['06 12345678', '0612345678'],
            'empty' => ['', ''],
        ];
    }

    #[DataProvider('getNormalizedNumbers')]
    public function testNormalize(string $number, string $expected): void
    {
        $this->assertSame($expected, (new MobileNumber())->normalize($number));
    }

    public static function getNumbers(): array
    {
        return [
            'E.164 number' => ['+31612345678', true, true],
            'E.164 number with separators' => ['+1 (415) 555-0123', true, true],
            'international 00 prefix' => ['0031612345678', true, true],
            'shortest E.164 number' => ['+1234567', true, true],
            'longest E.164 number' => ['+123456789012345', true, true],
            'too short' => ['+123456', false, false],
            'too long' => ['+1234567890123456', false, false],
            'country code starting with 0' => ['+0612345678', false, true],
            'national number' => ['0612345678', false, true],
            'letters' => ['+3161234567a', false, false],
            'plus sign in the middle' => ['31+612345678', false, false],
            'empty' => ['', false, false],
        ];
    }

    public function testMessagesExplainTheFormat(): void
    {
        $mobileNumber = new MobileNumber();

        $this->assertStringContainsString('+14155550123', $mobileNumber->getErrorMessage(true));
        $this->assertStringContainsString('7 to 15 digits', $mobileNumber->getErrorMessage(false));
        $this->assertStringContainsString('country code', $mobileNumber->getHint(true));
        $this->assertSame('', $mobileNumber->getHint(false));
    }

    #[DataProvider('getNumbers')]
    public function testIsValid(string $number, bool $validInternational, bool $validLenient): void
    {
        $mobileNumber = new MobileNumber();

        $this->assertSame($validInternational, $mobileNumber->isValid($number, true), 'international');
        $this->assertSame($validLenient, $mobileNumber->isValid($number, false), 'lenient');
    }
}
