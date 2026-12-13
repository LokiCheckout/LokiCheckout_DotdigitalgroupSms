<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Component\Checkout\Sms\MarketingTelephone;

use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\MarketingTelephone\MarketingTelephoneRepository;
use LokiCheckout\DotdigitalgroupSms\Component\Checkout\Sms\SmsConsentContext;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use LokiCheckout\DotdigitalgroupSms\Util\MobileNumber;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarketingTelephoneRepositoryTest extends TestCase
{
    public static function getNumbers(): array
    {
        return [
            [' 0031 (6) 1234-5678 ', '+31612345678'],
            ['---()...', ''],
            ['06 12345678', '0612345678'],
            [[], ''],
        ];
    }

    #[DataProvider('getNumbers')]
    public function testSavesNormalizedNumberForCurrentQuote(mixed $value, string $expected): void
    {
        $session = $this->createMock(SmsConsentSession::class);
        $session->expects($this->once())->method('setMarketingTelephone')->with(42, $expected);
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(42);
        $state = $this->createStub(CheckoutState::class);
        $state->method('getQuote')->willReturn($quote);
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getContext')->willReturn(new SmsConsentContext(dependencies: [
            'checkoutState' => $state,
            'smsConsentSession' => $session,
            'mobileNumber' => new MobileNumber(),
        ]));

        $repository = new MarketingTelephoneRepository();
        $repository->setComponent($component);
        $repository->saveValue($value);
    }
}
