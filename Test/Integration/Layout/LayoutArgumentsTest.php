<?php declare(strict_types=1);

namespace Yireo\AdditionalBlockTemplate\Test\Integration\Layout;

use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\Element\Template\File\Resolver;
use Magento\Framework\View\Layout;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\AdditionalBlockTemplate\Test\Integration\Stub\FixtureTemplateResolver;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoCache layout disabled
 */
class LayoutArgumentsTest extends TestCase
{
    private Resolver $originalResolver;
    private Context $originalContext;

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = $this->getTestObjectManager();
        $this->originalResolver = $objectManager->get(Resolver::class);
        $this->originalContext = $objectManager->get(Context::class);
        $objectManager->addSharedInstance($objectManager->create(FixtureTemplateResolver::class), Resolver::class);
        $objectManager->removeSharedInstance(Context::class);
    }

    protected function tearDown(): void
    {
        $objectManager = $this->getTestObjectManager();
        $objectManager->addSharedInstance($this->originalContext, Context::class);
        $objectManager->addSharedInstance($this->originalResolver, Resolver::class);
        parent::tearDown();
    }

    public function testArrayArgumentRespectsPositionsAndItemOrder(): void
    {
        $html = $this->renderBlock(<<<'XML'
            <block class="Magento\Framework\View\Element\Template" name="abt.test.block"
                   template="Yireo_AdditionalBlockTemplate::fixture/main.phtml">
                <arguments>
                    <argument name="additional_templates" xsi:type="array">
                        <item name="last" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/after.phtml
                            </item>
                            <item name="position" xsi:type="string">after</item>
                        </item>
                        <item name="first" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/before.phtml
                            </item>
                            <item name="position" xsi:type="string">before</item>
                        </item>
                        <item name="second" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/before.phtml
                            </item>
                            <item name="position" xsi:type="string">before</item>
                        </item>
                        <item name="inside" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/nest.phtml
                            </item>
                            <item name="position" xsi:type="string">nest</item>
                        </item>
                    </argument>
                </arguments>
            </block>
            XML);

        $this->assertSame(
            '<spanclass="before">first</span><spanclass="before">second</span>'
            . '<divclass="main">main<spanclass="nest">inside</span></div><spanclass="after">last</span>',
            $html
        );
    }

    public function testStringArgumentAppendsTemplateWithDefaultName(): void
    {
        $html = $this->renderBlock(<<<'XML'
            <block class="Magento\Framework\View\Element\Template" name="abt.test.block"
                   template="Yireo_AdditionalBlockTemplate::fixture/main.phtml">
                <arguments>
                    <argument name="additional_templates" xsi:type="string">
                        Yireo_AdditionalBlockTemplate::fixture/after.phtml
                    </argument>
                </arguments>
            </block>
            XML);

        $this->assertSame('<divclass="main">main</div><spanclass="after">default</span>', $html);
    }

    public function testBooleanArgumentControlsRenderingForEmptyBlock(): void
    {
        $html = $this->renderBlock(<<<'XML'
            <block class="Magento\Framework\View\Element\Template" name="abt.test.block"
                   template="Yireo_AdditionalBlockTemplate::fixture/empty.phtml">
                <arguments>
                    <argument name="additional_templates" xsi:type="array">
                        <item name="shown" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/after.phtml
                            </item>
                            <item name="render_when_empty" xsi:type="boolean">true</item>
                        </item>
                        <item name="hidden" xsi:type="array">
                            <item name="template" xsi:type="string">
                                Yireo_AdditionalBlockTemplate::fixture/after.phtml
                            </item>
                            <item name="render_when_empty" xsi:type="boolean">false</item>
                        </item>
                    </argument>
                </arguments>
            </block>
            XML);

        $this->assertSame('<spanclass="after">shown</span>', $html);
    }

    public function testReferenceBlockAddsTemplateToExistingBlock(): void
    {
        $html = $this->renderBlock(
            <<<'XML'
                <block class="Magento\Framework\View\Element\Template" name="abt.test.block"
                       template="Yireo_AdditionalBlockTemplate::fixture/main.phtml"/>
                XML,
            <<<'XML'
                <referenceBlock name="abt.test.block">
                    <arguments>
                        <argument name="additional_templates" xsi:type="string">
                            Yireo_AdditionalBlockTemplate::fixture/after.phtml
                        </argument>
                    </arguments>
                </referenceBlock>
                XML
        );

        $this->assertSame('<divclass="main">main</div><spanclass="after">default</span>', $html);
    }

    private function renderBlock(string ...$updates): string
    {
        $layout = Bootstrap::getObjectManager()->create(Layout::class);
        foreach ($updates as $update) {
            $layout->getUpdate()->addUpdate($update);
        }

        $layout->generateXml();
        $layout->generateElements();

        return (string)preg_replace('/\s+/', '', (string)$layout->renderElement('abt.test.block'));
    }

    private function getTestObjectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }
}
