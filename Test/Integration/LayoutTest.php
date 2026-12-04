<?php declare(strict_types=1);

namespace LokiCheckout\DotdigitalgroupSms\Test\Integration;

use Magento\Framework\View\LayoutFactory;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

#[AppArea('frontend')]
class LayoutTest extends TestCase
{
    use GetObjectManager;

    public static function getBlocks(): array
    {
        return [
            'transactional consent' => ['loki-checkout.dotdigital-sms.transactional-consent', 'checkbox', 'newsletter'],
            'marketing consent' => [
                'loki-checkout.dotdigital-sms.marketing-consent',
                'checkbox',
                'dotdigital-sms-transactional-consent',
            ],
            'marketing telephone' => [
                'loki-checkout.dotdigital-sms.marketing-telephone',
                '',
                'dotdigital-sms-marketing-consent',
            ],
        ];
    }

    #[DataProvider('getBlocks')]
    public function testBlockIsAddedToTheCheckoutSidebar(string $blockName, string $fieldType, string $after): void
    {
        $layoutXml = $this->getLayoutXml();

        $blocks = $layoutXml->xpath('//block[@name="' . $blockName . '"]') ?: [];
        $this->assertCount(1, $blocks);
        $this->assertSame('Loki_FieldComponents::form/field.phtml', (string)$blocks[0]['template']);

        $fieldTypes = $blocks[0]->xpath('arguments/argument[@name="field_type"]') ?: [];
        $this->assertSame($fieldType, trim((string)($fieldTypes[0] ?? ''), " \f\n\r\t\v\x00"));

        $moves = $layoutXml->xpath('//move[@element="' . $blockName . '"]') ?: [];
        $this->assertCount(1, $moves);
        $this->assertSame('loki-checkout.sidebar.other', (string)$moves[0]['destination']);
        $this->assertSame($after, (string)$moves[0]['after']);
    }

    public function testBlocksAreRenderedInTheSidebar(): void
    {
        $layout = $this->om()->get(LayoutFactory::class)->create();
        $layout->getUpdate()->load(['loki_checkout']);
        $layout->generateXml();
        $layout->generateElements();

        $this->assertSame(
            'loki-checkout.sidebar.other',
            $layout->getParentName('loki-checkout.dotdigital-sms.marketing-telephone')
        );
    }

    public function testDotdigitalTelephoneInputIsRemovedFromTheCheckout(): void
    {
        $removals = $this->getLayoutXml()->xpath('//referenceBlock[@name="international.telephone.input"][@remove="true"]');
        $this->assertNotEmpty($removals);
    }

    private function getLayoutXml(): SimpleXMLElement
    {
        $update = $this->om()->get(LayoutFactory::class)->create()->getUpdate();
        $update->load(['loki_checkout']);

        return $update->asSimplexml();
    }
}
