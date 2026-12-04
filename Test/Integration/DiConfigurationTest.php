<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use Loki\Components\Validator\ValidatorRegistry;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\DotdigitalgroupSms\Step\FinalStep\Task\SmsConsentTask;
use LokiCheckout\DotdigitalgroupSms\Validator\MobileNumberValidator;
use LokiCheckout\DotdigitalgroupSms\Observer\ApplySmsConsentObserver;
use LokiCheckout\DotdigitalgroupSms\Observer\ClearUpstreamSmsConsentObserver;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

#[AppArea('frontend')]
class DiConfigurationTest extends TestCase
{
    use GetObjectManager;

    public function testMobileNumberValidatorIsRegistered(): void
    {
        $validators = $this->om()->get(ValidatorRegistry::class)
            ->getApplicableValidators(['dotdigital_sms_mobile_number']);

        $this->assertArrayHasKey('dotdigital_sms_mobile_number', $validators);
        $this->assertInstanceOf(MobileNumberValidator::class, $validators['dotdigital_sms_mobile_number']);
    }

    public function testSmsConsentTaskIsAddedNextToTheCoreTasks(): void
    {
        $tasks = $this->om()->get(TaskListing::class)->getTasks();

        $this->assertInstanceOf(SmsConsentTask::class, $tasks['dotdigitalSmsConsent'] ?? null);
        $this->assertSame(
            'dotdigitalSmsConsent',
            array_key_first($tasks),
            'SMS consent must run before addresses are saved'
        );
        foreach (TaskListing::REQUIRED_TASKS as $requiredTask) {
            $this->assertArrayHasKey($requiredTask, $tasks);
        }
    }

    public function testObserversAreRegisteredInTheFrontend(): void
    {
        $eventConfig = $this->om()->get(EventConfig::class);
        $submitObservers = $eventConfig->getObservers('sales_model_service_quote_submit_before');
        $failureObservers = $eventConfig->getObservers('sales_model_service_quote_submit_failure');

        $this->assertSame(
            ApplySmsConsentObserver::class,
            $submitObservers['loki_checkout_dotdigitalgroup_sms_apply_consent']['instance'] ?? null
        );
        $this->assertSame(
            ClearUpstreamSmsConsentObserver::class,
            $failureObservers['loki_checkout_dotdigitalgroup_sms_clear_consent']['instance'] ?? null
        );
    }
}
