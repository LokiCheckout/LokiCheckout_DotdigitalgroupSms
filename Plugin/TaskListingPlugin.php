<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Plugin;

use LokiCheckout\Core\Step\FinalStep\TaskListing;

class TaskListingPlugin
{
    public const TASK_NAME = 'dotdigitalSmsConsent';

    /**
     * Run the SMS consent task first, before a new address is saved in the address book of the customer
     *
     * @param TaskListing $subject
     * @param array $tasks
     * @return array
     */
    public function afterGetTasks(TaskListing $subject, array $tasks): array
    {
        if (false === isset($tasks[self::TASK_NAME])) {
            return $tasks;
        }

        return [self::TASK_NAME => $tasks[self::TASK_NAME]] + $tasks;
    }
}
