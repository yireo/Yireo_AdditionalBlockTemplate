<?php declare(strict_types=1);

namespace Yireo\AdditionalBlockTemplate\Test\Integration\Observer;

use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdditionalBlockTemplate\Test\Integration\Stub\FixtureTemplateResolver;

/**
 * @magentoAppArea adminhtml
 */
class AddAdditionalTemplateToBlockOutputAdminhtmlTest extends TestCase
{
    public function testAdditionalTemplatesAreNotRenderedInAdminhtml(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $eventConfig = $objectManager->get(EventConfig::class);
        $this->assertArrayNotHasKey(
            'Yireo_AdditionalBlockTemplate::addAdditionalTemplateToBlockOutput',
            $eventConfig->getObservers('view_block_abstract_to_html_after')
        );

        $context = $objectManager->create(Context::class, [
            'resolver' => $objectManager->create(FixtureTemplateResolver::class),
        ]);
        $block = $objectManager->create(Template::class, [
            'context' => $context,
            'data' => [
                'template' => 'Yireo_AdditionalBlockTemplate::fixture/main.phtml',
                'additional_templates' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml',
            ],
        ]);

        $this->assertSame('<divclass="main">main</div>', preg_replace('/\s+/', '', (string)$block->toHtml()));
    }
}
