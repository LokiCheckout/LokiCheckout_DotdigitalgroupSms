<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use PHPUnit\Framework\TestCase;

class MobileNumberTest extends TestCase
{
    use TestTrait;

    public function testNormalizeIsIdempotent(): void
    {
        $mobileNumber = new MobileNumber();

        $this->forAll(Generators::string())
            ->then(function (string $number) use ($mobileNumber): void {
                $normalized = $mobileNumber->normalize($number);

                $this->assertSame($normalized, $mobileNumber->normalize($normalized));
            });
    }

    public function testSeparatorOnlyInputNormalizesToEmpty(): void
    {
        $mobileNumber = new MobileNumber();
        $this->forAll(Generators::vector(20, Generators::elements(' ', '-', '.', '/', '(', ')', "\t")))
            ->then(function (array $separators) use ($mobileNumber): void {
                $this->assertSame('', $mobileNumber->normalize(implode('', $separators)));
            });
    }

    public function testSeparatorsDoNotChangeAnInternationalNumber(): void
    {
        $mobileNumber = new MobileNumber();

        $this->forAll(
            Generators::choose(1, 9),
            Generators::vector(14, Generators::choose(0, 9)),
            Generators::choose(6, 14),
            Generators::vector(15, Generators::elements('', ' ', '-', '.', '/', '(', ')', '  '))
        )->then(function (int $firstDigit, array $digits, int $length, array $separators) use ($mobileNumber): void {
            $number = '+' . $firstDigit . implode('', array_slice($digits, 0, $length));
            $formatted = '+';
            foreach (str_split(substr($number, 1)) as $index => $digit) {
                $formatted .= $digit . $separators[$index];
            }

            $this->assertSame($number, $mobileNumber->normalize(' ' . $formatted . ' '));
            $this->assertTrue($mobileNumber->isValid($formatted, true), $formatted);
            $this->assertTrue($mobileNumber->isValid('00' . substr($formatted, 1), true), $formatted);
        });
    }

    public function testInternationalNumbersAreAlsoValidLeniently(): void
    {
        $mobileNumber = new MobileNumber();

        $this->forAll($this->characters('+', ' ', '(', ')', '-', ...range('0', '9')))
            ->then(function (string $number) use ($mobileNumber): void {
                if ($mobileNumber->isValid($number, true)) {
                    $this->assertTrue($mobileNumber->isValid($number, false), $number);
                }
            });
    }

    public function testNumbersWithLettersAreNeverValid(): void
    {
        $mobileNumber = new MobileNumber();

        $this->forAll(
            $this->characters('+', ...range('0', '9')),
            Generators::elements(...range('a', 'z')),
            $this->characters(...range('0', '9'))
        )->then(function (string $prefix, string $letter, string $suffix) use ($mobileNumber): void {
            $number = $prefix . $letter . $suffix;

            $this->assertFalse($mobileNumber->isValid($number, true), $number);
            $this->assertFalse($mobileNumber->isValid($number, false), $number);
        });
    }

    private function characters(string ...$characters): \Eris\Generator
    {
        return Generators::map(
            fn (array $values): string => implode('', $values),
            Generators::seq(Generators::elements(...$characters))
        );
    }
}
