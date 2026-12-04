<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Plugin;

use LokiCheckout\Core\Step\FinalStep\Task\TaskInterface;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\DotdigitalgroupSms\Plugin\TaskListingPlugin;
use PHPUnit\Framework\TestCase;

class TaskListingPluginTest extends TestCase
{
    public function testMovesSmsConsentTaskBeforeAllOtherTasks(): void
    {
        $agreements = $this->createMock(TaskInterface::class);
        $saveInAddressBook = $this->createMock(TaskInterface::class);
        $smsConsent = $this->createMock(TaskInterface::class);

        $tasks = (new TaskListingPlugin())->afterGetTasks(
            $this->createMock(TaskListing::class),
            [
                'agreements' => $agreements,
                'saveInAddressBook' => $saveInAddressBook,
                'dotdigitalSmsConsent' => $smsConsent,
            ]
        );

        $this->assertSame(['dotdigitalSmsConsent', 'agreements', 'saveInAddressBook'], array_keys($tasks));
        $this->assertSame($smsConsent, $tasks['dotdigitalSmsConsent']);
        $this->assertSame($saveInAddressBook, $tasks['saveInAddressBook']);
    }

    public function testKeepsTasksWithoutSmsConsentTask(): void
    {
        $tasks = [
            'agreements' => $this->createMock(TaskInterface::class),
            'newsletter' => $this->createMock(TaskInterface::class),
        ];

        $this->assertSame(
            $tasks,
            (new TaskListingPlugin())->afterGetTasks($this->createMock(TaskListing::class), $tasks)
        );
    }
}
