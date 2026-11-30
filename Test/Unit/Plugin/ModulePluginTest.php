<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Unit\Plugin;

use Composer\InstalledVersions;
use Dotdigitalgroup\Email\Model\Connector\Module;
use LokiCheckout\DotdigitalgroupSms\Plugin\ModulePlugin;
use PHPUnit\Framework\TestCase;

class ModulePluginTest extends TestCase
{
    public function testAddsLokiModuleWithoutExistingModules(): void
    {
        $result = (new ModulePlugin())->beforeFetchActiveModules($this->getModule());

        $this->assertCount(1, $result);
        $this->assertCount(1, $result[0]);
        $this->assertSame(ModulePlugin::MODULE_DESCRIPTION, $result[0][0]['name']);
        $this->assertIsString($result[0][0]['version']);
        $this->assertNotSame('', $result[0][0]['version']);
    }

    public function testAppendsLokiModuleAfterExistingModules(): void
    {
        $existing = [
            ['name' => 'First module', 'version' => '1.0.0'],
            ['name' => 'Second module', 'version' => '2.0.0'],
        ];

        $result = (new ModulePlugin())->beforeFetchActiveModules($this->getModule(), $existing);

        $modules = $result[0];
        $this->assertCount(3, $modules);
        $this->assertSame($existing[0], $modules[0]);
        $this->assertSame($existing[1], $modules[1]);
        $this->assertSame(ModulePlugin::MODULE_DESCRIPTION, $modules[2]['name']);
    }

    public function testUsesInstalledPackageVersion(): void
    {
        if (false === InstalledVersions::isInstalled(ModulePlugin::PACKAGE_NAME)) {
            $this->markTestSkipped('Package ' . ModulePlugin::PACKAGE_NAME . ' is not installed via Composer');
        }

        $result = (new ModulePlugin())->beforeFetchActiveModules($this->getModule());

        $this->assertSame(
            InstalledVersions::getPrettyVersion(ModulePlugin::PACKAGE_NAME),
            $result[0][0]['version']
        );
    }

    public function testFallsBackToUnknownVersionWhenPackageIsNotInstalled(): void
    {
        $plugin = new ModulePlugin('loki-checkout/magento2-package-that-does-not-exist');

        $result = $plugin->beforeFetchActiveModules($this->getModule());

        $this->assertSame(ModulePlugin::UNKNOWN_VERSION, $result[0][0]['version']);
    }

    private function getModule(): Module
    {
        return $this->getMockBuilder(Module::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
