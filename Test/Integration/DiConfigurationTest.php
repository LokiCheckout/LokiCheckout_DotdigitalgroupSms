<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use Loki\Components\Validator\ValidatorRegistry;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\DotdigitalgroupSms\Step\FinalStep\Task\SmsConsentTask;
use LokiCheckout\DotdigitalgroupSms\Validator\MobileNumberValidator;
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
        foreach (TaskListing::REQUIRED_TASKS as $requiredTask) {
            $this->assertArrayHasKey($requiredTask, $tasks);
        }
    }
}
