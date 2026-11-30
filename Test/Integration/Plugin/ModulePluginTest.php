<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration\Plugin;

use Dotdigitalgroup\Email\Block\Adminhtml\Dashboard\Information;
use Dotdigitalgroup\Email\Model\Connector\Module;
use LokiCheckout\DotdigitalgroupSms\Plugin\ModulePlugin;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

class ModulePluginTest extends TestCase
{
    use AssertInterceptorPluginIsRegistered;
    use GetObjectManager;

    public function testPluginRegistration(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            Module::class,
            ModulePlugin::class,
            'loki_checkout_dotdigitalgroup_sms'
        );
    }

    public function testFetchActiveModulesContainsLokiModule(): void
    {
        $modules = $this->om()->create(Module::class)->fetchActiveModules();

        $this->assertSame(Module::MODULE_DESCRIPTION, $modules[0]['name']);

        $lokiModules = $this->getLokiModules($modules);
        $this->assertCount(1, $lokiModules);

        $lokiModule = reset($lokiModules);
        $this->assertIsString($lokiModule['version']);
        $this->assertNotSame('', $lokiModule['version']);
    }

    public function testFetchActiveModulesKeepsGivenModules(): void
    {
        $existing = ['name' => 'Other module', 'version' => '1.2.3'];

        $modules = $this->om()->create(Module::class)->fetchActiveModules([$existing]);

        $this->assertContains($existing, $modules);
        $this->assertCount(1, $this->getLokiModules($modules));
    }

    #[AppArea('adminhtml')]
    public function testDashboardInformationBlockContainsLokiModule(): void
    {
        $block = $this->om()->create(Information::class);

        $this->assertCount(1, $this->getLokiModules($block->fetchActiveModules()));
    }

    private function getLokiModules(array $modules): array
    {
        return array_filter(
            $modules,
            fn (array $module) => $module['name'] === ModulePlugin::MODULE_DESCRIPTION
        );
    }
}
