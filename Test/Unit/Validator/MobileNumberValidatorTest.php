<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Validator;

use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use LokiCheckout\DotdigitalgroupSms\Validator\MobileNumberValidator;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MobileNumberValidatorTest extends TestCase
{
    public static function getValues(): array
    {
        return [
            'international number, validation enabled' => ['+31 6 12345678', true, true],
            'national number, validation enabled' => ['0612345678', true, false],
            'national number, validation disabled' => ['0612345678', false, true],
            'letters, validation disabled' => ['call me', false, false],
            'empty value is left to the required check' => ['', true, true],
            'only whitespace is left to the required check' => ['  ', true, true],
            'null is left to the required check' => [null, true, true],
            'array' => [['+31612345678'], false, false],
            'integer' => [31612345678, false, true],
        ];
    }

    #[DataProvider('getValues')]
    public function testValidate(mixed $value, bool $international, bool $valid): void
    {
        $result = $this->getValidator($international)->validate($value);

        if ($valid) {
            $this->assertTrue($result);
            return;
        }

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function testInvalidTypeGetsTheGenericErrorMessage(): void
    {
        $result = $this->getValidator(true)->validate(['+31612345678']);

        $this->assertSame(['Please enter a valid mobile number with 7 to 15 digits, for example 2025550123.'], $result);
    }

    public function testErrorMessageAsksForInternationalFormat(): void
    {
        $result = $this->getValidator(true)->validate('0612345678');

        $this->assertIsArray($result);
        $this->assertStringContainsString('international format', (string)$result[0]);
    }

    public function testQuoteStoreTakesPrecedenceOverCurrentStore(): void
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getStoreId')->willReturn(7);
        $state = $this->createStub(CheckoutState::class);
        $state->method('getQuote')->willReturn($quote);
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getContext')->willReturn(new SmsConsentContext(dependencies: ['checkoutState' => $state]));

        $result = $this->getValidator(true, 7)->validate('0612345678', $component);

        $this->assertIsArray($result);
    }

    private function getValidator(bool $international, int $storeId = 5): MobileNumberValidator
    {
        $config = $this->createMock(SmsConsentConfig::class);
        $config->method('isPhoneNumberValidationEnabled')->with($storeId)->willReturn($international);
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn('5');
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new MobileNumberValidator($config, new MobileNumber(), $storeManager);
    }
}
