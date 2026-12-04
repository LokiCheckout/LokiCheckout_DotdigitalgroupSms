<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Model;

use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\ConsentVisibility;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConsentVisibilityTest extends TestCase
{
    public static function getTransactionalCases(): array
    {
        return [
            'enabled, US shipping address' => [true, false, 'US', 'NL', true],
            'enabled, lowercase country' => [true, false, 'us', 'NL', true],
            'enabled, NL shipping address' => [true, false, 'NL', 'US', false],
            'enabled, virtual cart uses billing address' => [true, true, 'NL', 'US', true],
            'enabled, virtual cart with NL billing address' => [true, true, 'US', 'NL', false],
            'enabled, no country yet' => [true, false, null, 'US', false],
            'disabled, US shipping address' => [false, false, 'US', 'US', false],
        ];
    }

    #[DataProvider('getTransactionalCases')]
    public function testIsTransactionalConsentVisible(
        bool $enabled,
        bool $isVirtual,
        ?string $shippingCountry,
        ?string $billingCountry,
        bool $expected
    ): void {
        $config = $this->createMock(SmsConsentConfig::class);
        $config->method('isTransactionalConsentEnabled')->with(3)->willReturn($enabled);
        $config->method('getTransactionalConsentCountries')->with(3)->willReturn(['us']);

        $quote = $this->getQuote($isVirtual, $this->getAddress($shippingCountry), $this->getAddress($billingCountry));

        $this->assertSame($expected, (new ConsentVisibility($config))->isTransactionalConsentVisible($quote));
    }

    public static function getMarketingCases(): array
    {
        return [
            'enabled, new address' => [true, false, null, null, true],
            'enabled, saved shipping address' => [true, false, 12, null, false],
            'enabled, virtual cart with new billing address' => [true, true, 12, null, true],
            'enabled, virtual cart with saved billing address' => [true, true, null, 14, false],
            'disabled, new address' => [false, false, null, null, false],
        ];
    }

    #[DataProvider('getMarketingCases')]
    public function testIsMarketingConsentVisible(
        bool $enabled,
        bool $isVirtual,
        ?int $shippingAddressId,
        ?int $billingAddressId,
        bool $expected
    ): void {
        $config = $this->createMock(SmsConsentConfig::class);
        $config->method('isMarketingConsentEnabled')->with(3)->willReturn($enabled);

        $quote = $this->getQuote(
            $isVirtual,
            $this->getAddress('NL', $shippingAddressId),
            $this->getAddress('NL', $billingAddressId)
        );

        $this->assertSame($expected, (new ConsentVisibility($config))->isMarketingConsentVisible($quote));
    }

    private function getQuote(bool $isVirtual, Address $shippingAddress, Address $billingAddress): Quote
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getStoreId')->willReturn('3');
        $quote->method('isVirtual')->willReturn($isVirtual);
        $quote->method('getShippingAddress')->willReturn($shippingAddress);
        $quote->method('getBillingAddress')->willReturn($billingAddress);

        return $quote;
    }

    private function getAddress(?string $countryId, ?int $customerAddressId = null): Address
    {
        $address = $this->createMock(Address::class);
        $address->method('getCountryId')->willReturn($countryId);
        $address->method('getCustomerAddressId')->willReturn($customerAddressId);

        return $address;
    }
}
