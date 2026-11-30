<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Plugin;

use Composer\InstalledVersions;
use Dotdigitalgroup\Email\Model\Connector\Module;

class ModulePlugin
{
    public const MODULE_DESCRIPTION = 'Loki Checkout Compatibility module for Dotdigitalgroup_Sms';
    public const PACKAGE_NAME = 'loki-checkout/magento2-dotdigitalgroup-sms';
    public const UNKNOWN_VERSION = 'unknown';

    /**
     * @param string $packageName
     */
    public function __construct(
        private readonly string $packageName = self::PACKAGE_NAME
    ) {
    }

    /**
     * Before fetch active module details
     *
     * @param Module $module
     * @param array $modules
     * @return array
     */
    public function beforeFetchActiveModules(Module $module, array $modules = []): array
    {
        $modules[] = [
            'name' => self::MODULE_DESCRIPTION,
            'version' => $this->getVersion(),
        ];

        return [
            $modules
        ];
    }

    /**
     * Get the installed version of this package
     *
     * @return string
     */
    private function getVersion(): string
    {
        if (false === InstalledVersions::isInstalled($this->packageName)) {
            return self::UNKNOWN_VERSION;
        }

        $version = InstalledVersions::getPrettyVersion($this->packageName);

        return is_string($version) && $version !== '' ? $version : self::UNKNOWN_VERSION;
    }
}
