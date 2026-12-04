<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration\Step\FinalStep\Task;

use Dotdigitalgroup\Sms\Model\ResourceModel\SmsContact\CollectionFactory as SmsContactCollectionFactory;
use Dotdigitalgroup\Sms\Model\Subscriber;
use Loki\Components\Exception\RedirectException;
use LokiCheckout\DotdigitalgroupSms\Config\SmsConsentConfig;
use LokiCheckout\DotdigitalgroupSms\Model\SmsConsentSession;
use LokiCheckout\DotdigitalgroupSms\Observer\ApplySmsConsentObserver;
use LokiCheckout\DotdigitalgroupSms\Observer\ClearUpstreamSmsConsentObserver;
use LokiCheckout\DotdigitalgroupSms\Step\FinalStep\Task\SmsConsentTask;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Indexer\Test\Fixture\ScheduleMode;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

#[
    AppArea('frontend'),
    DbIsolation(false),
    DataFixture(ScheduleMode::class, ['indexer' => 'catalogsearch_fulltext']),
    DataFixture(ProductFixture::class, as: 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
]
class SmsConsentTaskTest extends TestCase
{
    use GetObjectManager;

    private const US_ADDRESS = ['country_id' => 'US', 'region_id' => 1, 'postcode' => '36104'];
    private const NL_ADDRESS = ['country_id' => 'NL', 'region_id' => null, 'postcode' => '1011AB'];

    protected function setUp(): void
    {
        $this->om()->get(SmsConsentSession::class)->clear();
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
    ]
    public function testTransactionalConsentIsRecordedOnTheOrder(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $this->om()->get(SmsConsentSession::class)->setTransactionalConsent($this->getQuoteId(), true);

        $orderId = $this->placeOrder();

        $this->assertSame(['requires' => 1, 'opt_in' => 1], $this->getTransactionalOptIn($orderId));
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
    ]
    public function testUncheckedTransactionalConsentIsRecordedAsNoOptIn(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $orderId = $this->placeOrder();

        $this->assertSame(['requires' => 1, 'opt_in' => 0], $this->getTransactionalOptIn($orderId));
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
    ]
    public function testTransactionalConsentIsNotRecordedForCountriesWithoutConsent(): void
    {
        $this->prepareCart(self::NL_ADDRESS);
        $this->om()->get(SmsConsentSession::class)->setTransactionalConsent($this->getQuoteId(), true);

        $orderId = $this->placeOrder();

        $this->assertSame(0, $this->getTransactionalOptIn($orderId)['requires']);
    }

    #[
        Config('transactional_sms/consent/enabled', '0', 'store', 'default'),
    ]
    public function testTransactionalConsentIsNotRecordedWhenDisabled(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $this->om()->get(SmsConsentSession::class)->setTransactionalConsent($this->getQuoteId(), true);

        $orderId = $this->placeOrder();

        $this->assertSame(0, $this->getTransactionalOptIn($orderId)['requires']);
    }

    #[
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
        Config('transactional_sms/sms_settings/phone_number_validation', '1', 'store', 'default'),
    ]
    public function testMarketingConsentSubscribesTheContact(): void
    {
        $this->prepareCart(self::NL_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '0031 6 1234 5678');

        $orderId = $this->placeOrder();

        $contact = $this->getSmsContact($orderId);
        $this->assertNotNull($contact);
        $this->assertSame('+31612345678', (string)$contact->getMobileNumber());
        $this->assertEquals(Subscriber::STATUS_SUBSCRIBED, $contact->getSmsSubscriberStatus());
    }

    #[
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testDeclinedMarketingConsentDoesNotSubscribeTheContact(): void
    {
        $this->prepareCart(self::NL_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setMarketingConsent($this->getQuoteId(), false);
        $session->setMarketingTelephone($this->getQuoteId(), '+31612345678');
        $this->om()->get(CheckoutSession::class)
            ->setData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE, '+31612345678');

        $orderId = $this->placeOrder();

        $this->assertNull($this->getSmsContact($orderId));
    }

    #[
        Config('connector_api_credentials/api/enabled', '0', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testMarketingConsentIsIgnoredWhenApiIsDisabled(): void
    {
        $this->prepareCart(self::NL_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '+31612345678');

        $orderId = $this->placeOrder();

        $this->assertNull($this->getSmsContact($orderId));
    }

    #[
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
        Config('transactional_sms/sms_settings/phone_number_validation', '1', 'store', 'default'),
    ]
    public function testInvalidMobileNumberStopsTheOrder(): void
    {
        $this->prepareCart(self::NL_ADDRESS, false);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '0612345678');

        $this->assertOrderIsStopped('international format');
    }

    #[
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testEmptyMobileNumberStopsTheOrder(): void
    {
        $this->prepareCart(self::NL_ADDRESS, false);
        $this->om()->get(SmsConsentSession::class)->setMarketingConsent($this->getQuoteId(), true);

        $this->assertOrderIsStopped('Please enter your mobile number');
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testConsentIsClearedAfterTheOrder(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setTransactionalConsent($this->getQuoteId(), true);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '+13340000000');

        $this->placeOrder();

        $checkoutSession = $this->om()->get(CheckoutSession::class);
        $this->assertFalse($session->getTransactionalConsent($this->getQuoteId()));
        $this->assertFalse($session->getMarketingConsent($this->getQuoteId()));
        $this->assertSame('', $session->getMarketingTelephone($this->getQuoteId()));
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_MARKETING_CONSENT));
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testConsentChoicesAreIndependent(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '+13340000000');

        $orderId = $this->placeOrder();

        $this->assertSame(['requires' => 1, 'opt_in' => 0], $this->getTransactionalOptIn($orderId));
        $this->assertNotNull($this->getSmsContact($orderId));
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
    ]
    public function testNothingIsHandedOverWhenSmsModuleIsDisabled(): void
    {
        $this->prepareCart(self::US_ADDRESS, false);
        $config = $this->createMock(SmsConsentConfig::class);
        $config->method('isAvailable')->willReturn(false);
        $this->om()->get(SmsConsentSession::class)->setTransactionalConsent($this->getQuoteId(), true);

        $task = $this->om()->create(SmsConsentTask::class, ['config' => $config]);
        $task->beforePlaceOrder($this->getQuote());
        $this->runObserver(ApplySmsConsentObserver::class, $this->getQuote());

        $this->assertNull(
            $this->om()->get(CheckoutSession::class)->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT)
        );
    }

    #[
        Config('transactional_sms/consent/enabled', '1', 'store', 'default'),
        Config('connector_api_credentials/api/enabled', '1', 'store', 'default'),
        Config('connector_consent/sms/checkout_enabled', '1', 'store', 'default'),
    ]
    public function testConsentIsRevokedWhenTheQuoteCannotBeSubmitted(): void
    {
        $this->prepareCart(self::US_ADDRESS);
        $session = $this->om()->get(SmsConsentSession::class);
        $session->setTransactionalConsent($this->getQuoteId(), true);
        $session->setMarketingConsent($this->getQuoteId(), true);
        $session->setMarketingTelephone($this->getQuoteId(), '+13340000000');
        $quote = $this->getQuote();
        $checkoutSession = $this->om()->get(CheckoutSession::class);

        $this->om()->get(SmsConsentTask::class)->beforePlaceOrder($quote);
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));

        $this->runObserver(ApplySmsConsentObserver::class, $quote);
        $this->assertTrue($checkoutSession->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertSame('+13340000000', $checkoutSession->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));

        $this->runObserver(ClearUpstreamSmsConsentObserver::class, $quote);
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_TRANSACTIONAL_CONSENT));
        $this->assertNull($checkoutSession->getData(SmsConsentSession::UPSTREAM_MARKETING_TELEPHONE));
        $this->assertTrue($session->getMarketingConsent($this->getQuoteId()));
    }

    private function prepareCart(array $address, bool $complete = true): void
    {
        $cartId = (int)DataFixtureStorageManager::getStorage()->get('cart')->getId();
        $this->om()->create(SetShippingAddressFixture::class)->apply(['cart_id' => $cartId, 'address' => $address]);
        if (false === $complete) {
            return;
        }

        $this->om()->create(SetDeliveryMethodFixture::class)->apply(['cart_id' => $cartId]);
        $this->om()->create(SetPaymentMethodFixture::class)->apply(['cart_id' => $cartId]);
    }

    private function assertOrderIsStopped(string $expectedMessage): void
    {
        $messageManager = $this->om()->get(MessageManager::class);
        $messageManager->getMessages(true);

        try {
            $this->om()->get(SmsConsentTask::class)->beforePlaceOrder($this->getQuote());
            $this->fail('Placing the order was not stopped');
        } catch (RedirectException $exception) {
            $this->assertStringContainsString($expectedMessage, $exception->getMessage());
        }

        $errors = $messageManager->getMessages(true)->getErrors();
        $this->assertCount(1, $errors);
        $this->assertStringContainsString($expectedMessage, (string)$errors[0]->getText());
    }

    private function placeOrder(): int
    {
        $quote = $this->getQuote();
        $task = $this->om()->get(SmsConsentTask::class);

        $task->beforePlaceOrder($quote);
        $orderId = (int)$this->om()->get(CartManagementInterface::class)->placeOrder($quote->getId());
        $task->afterPlaceOrder($orderId);

        $this->assertGreaterThan(0, $orderId);

        return $orderId;
    }

    private function runObserver(string $observerClass, Quote $quote): void
    {
        $this->om()->get($observerClass)->execute(new Observer(['event' => new Event(['quote' => $quote])]));
    }

    private function getQuoteId(): int
    {
        return (int)DataFixtureStorageManager::getStorage()->get('cart')->getId();
    }

    private function getQuote(): Quote
    {
        $cart = DataFixtureStorageManager::getStorage()->get('cart');
        /** @var Quote $quote */
        $quote = $this->om()->get(CartRepositoryInterface::class)->get((int)$cart->getId());

        return $quote;
    }

    private function getTransactionalOptIn(int $orderId): array
    {
        $resourceConnection = $this->om()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                $resourceConnection->getTableName('email_order'),
                ['sms_transactional_requires_opt_in', 'sms_transactional_opt_in']
            )
            ->where('order_id = ?', $orderId);
        $row = $connection->fetchRow($select) ?: [];

        return [
            'requires' => (int)($row['sms_transactional_requires_opt_in'] ?? 0),
            'opt_in' => (int)($row['sms_transactional_opt_in'] ?? 0),
        ];
    }

    private function getSmsContact(int $orderId): ?\Magento\Framework\DataObject
    {
        $order = $this->om()->get(OrderRepositoryInterface::class)->get($orderId);
        $contact = $this->om()->get(SmsContactCollectionFactory::class)->create()
            ->loadByCustomerEmail((string)$order->getCustomerEmail(), 1);
        if (!$contact || !$contact->getId()) {
            return null;
        }

        if ((int)$contact->getSmsSubscriberStatus() !== Subscriber::STATUS_SUBSCRIBED) {
            return null;
        }

        return $contact;
    }
}
