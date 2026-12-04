<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use LokiCheckout\Core\Config\LokiCheckoutModules;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use GetObjectManager;

    public function testModule(): void
    {
        $moduleNames = [
            'LokiCheckout_DotdigitalgroupSms',
            'LokiCheckout_Core',
            'Dotdigitalgroup_Email',
            'Dotdigitalgroup_Sms',
        ];

        foreach ($moduleNames as $moduleName) {
            $this->assertModuleIsEnabled($moduleName);
            $this->assertModuleIsRegistered($moduleName);
        }
    }

    public function testModuleIsRegisteredAsLokiCheckoutModule(): void
    {
        $lokiCheckoutModules = $this->om()->get(LokiCheckoutModules::class);

        $this->assertTrue($lokiCheckoutModules->hasModule('LokiCheckout_DotdigitalgroupSms'));
    }
}
