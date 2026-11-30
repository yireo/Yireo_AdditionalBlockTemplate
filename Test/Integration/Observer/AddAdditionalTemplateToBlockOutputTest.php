<?php declare(strict_types=1);

namespace Yireo\AdditionalBlockTemplate\Test\Integration\Observer;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\State;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Block\Html\Header;
use PHPUnit\Framework\TestCase;
use Yireo\AdditionalBlockTemplate\Observer\AddAdditionalTemplateToBlockOutput;
use Yireo\AdditionalBlockTemplate\Test\Integration\Stub\FixtureTemplateResolver;

/**
 * @magentoAppArea frontend
 */
class AddAdditionalTemplateToBlockOutputTest extends TestCase
{
    public function testObserverIsRegisteredInFrontendArea()
    {
        $eventConfig = Bootstrap::getObjectManager()->get(EventConfig::class);
        $observers = $eventConfig->getObservers('view_block_abstract_to_html_after');

        $this->assertArrayHasKey('Yireo_AdditionalBlockTemplate::addAdditionalTemplateToBlockOutput', $observers);
        $this->assertSame(
            AddAdditionalTemplateToBlockOutput::class,
            ltrim($observers['Yireo_AdditionalBlockTemplate::addAdditionalTemplateToBlockOutput']['instance'], '\\')
        );
    }

    public function testRendersAdditionalTemplatesAroundRealBlock()
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
            'first' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/before.phtml', 'position' => 'before'],
            'second' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml', 'position' => 'after'],
            'third' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/nest.phtml', 'position' => 'nest'],
        ]);

        $html = preg_replace('/\s+/', '', (string)$block->toHtml());

        $this->assertSame(
            '<spanclass="before">first</span><divclass="main">main<spanclass="nest">third</span></div>'
            . '<spanclass="after">second</span>',
            $html
        );
        $this->assertNull($block->getData('additional_template_name'));
    }

    public function testSkipsAdditionalTemplatesForEmptyBlock()
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/empty.phtml', [
            'first' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml'],
        ]);

        $this->assertSame('', trim((string)$block->toHtml(), " \f\n\r\t\v\x00"));
    }

    public function testRendersAdditionalTemplatesForEmptyBlockWhenOptedIn()
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/empty.phtml', [
            'first' => [
                'template' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml',
                'render_when_empty' => true,
            ],
        ]);

        $this->assertSame('<spanclass="after">first</span>', preg_replace('/\s+/', '', (string)$block->toHtml()));
    }

    public function testSkipsTemplateWithTraversal()
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
            'first' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/../_files/after.phtml'],
        ]);

        $this->assertSame('<divclass="main">main</div>', preg_replace('/\s+/', '', (string)$block->toHtml()));
    }

    /**
     * @magentoCache block_html enabled
     */
    public function testRendersAdditionalTemplatesForBlockFromCache(): void
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
            'first' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml'],
        ]);
        $block->addData([
            'cache_key' => 'yireo_additional_block_template_integration',
            'cache_lifetime' => 300,
        ]);

        $cache = Bootstrap::getObjectManager()->get(CacheInterface::class);
        $cacheKey = $block->getCacheKey();
        $cache->remove($cacheKey);

        try {
            $html = (string)$block->toHtml();
            $this->assertSame(
                '<divclass="main">main</div><spanclass="after">first</span>',
                preg_replace('/\s+/', '', $html)
            );
            $this->assertSame(
                '<divclass="main">main</div>',
                preg_replace('/\s+/', '', (string)$cache->load($cacheKey))
            );

            $cachedBlock = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/empty.phtml', [
                'first' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/after.phtml'],
            ]);
            $cachedBlock->addData([
                'cache_key' => 'yireo_additional_block_template_integration',
                'cache_lifetime' => 300,
            ]);
            $this->assertSame($html, $cachedBlock->toHtml());

            $block->setData('additional_templates', [
                'second' => [
                    'template' => 'Yireo_AdditionalBlockTemplate::fixture/before.phtml',
                    'position' => 'before',
                ],
            ]);
            $this->assertSame(
                '<spanclass="before">second</span><divclass="main">main</div>',
                preg_replace('/\s+/', '', (string)$block->toHtml())
            );
        } finally {
            $cache->remove($cacheKey);
        }
    }

    public function testResolvesRealModuleTemplate(): void
    {
        $block = Bootstrap::getObjectManager()->create(Header::class, [
            'data' => [
                'template' => 'Magento_Theme::html/header.phtml',
                'show_part' => 'welcome',
                'copyright' => 'ABT copyright',
            ],
        ]);
        $originalHtml = (string)$block->toHtml();
        $this->assertStringContainsString('<li class="greet welcome"', $originalHtml);
        $this->assertStringNotContainsString('<small class="copyright">', $originalHtml);

        $block->setData('additional_templates', 'Magento_Theme::html/copyright.phtml');
        $html = (string)$block->toHtml();

        $this->assertStringStartsWith($originalHtml, $html);
        $this->assertSame(
            '<smallclass="copyright"><span>ABTcopyright</span></small>',
            preg_replace('/\s+/', '', substr($html, strlen($originalHtml)))
        );
    }

    public function testMissingTemplateIsSkippedInDefaultMode(): void
    {
        $state = Bootstrap::getObjectManager()->get(State::class);
        $originalMode = $state->getMode();
        $state->setMode(State::MODE_DEFAULT);

        try {
            $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
                'missing' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/missing.phtml'],
            ]);

            $this->assertSame('<divclass="main">main</div>', preg_replace('/\s+/', '', (string)$block->toHtml()));
        } finally {
            $state->setMode($originalMode);
        }
    }

    /**
     * @magentoAppIsolation enabled
     */
    public function testMissingTemplateThrowsInDeveloperModeAndResetsName(): void
    {
        $state = Bootstrap::getObjectManager()->get(State::class);
        $originalMode = $state->getMode();
        $state->setMode(State::MODE_DEVELOPER);

        try {
            $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
                'missing' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/missing.phtml'],
            ]);
            $this->expectException(ValidatorException::class);
            $this->expectExceptionMessage('missing.phtml');

            try {
                $block->toHtml();
            } finally {
                $this->assertNull($block->getData('additional_template_name'));
            }
        } finally {
            $state->setMode($originalMode);
        }
    }

    public function testCustomTemplateBlockSubclass(): void
    {
        $block = $this->createBlock('Yireo_AdditionalBlockTemplate::fixture/main.phtml', [
            'header' => ['template' => 'Yireo_AdditionalBlockTemplate::fixture/nest.phtml', 'position' => 'nest'],
        ], Header::class);

        $this->assertInstanceOf(Header::class, $block);
        $this->assertSame(
            '<divclass="main">main<spanclass="nest">header</span></div>',
            preg_replace('/\s+/', '', (string)$block->toHtml())
        );
        $this->assertNull($block->getData('additional_template_name'));
    }

    private function createBlock(
        string $template,
        array $additionalTemplates,
        string $blockClass = Template::class
    ): Template {
        $objectManager = Bootstrap::getObjectManager();
        $context = $objectManager->create(Context::class, [
            'resolver' => $objectManager->create(FixtureTemplateResolver::class),
        ]);

        return $objectManager->create($blockClass, [
            'context' => $context,
            'data' => [
                'template' => $template,
                'additional_templates' => $additionalTemplates,
            ],
        ]);
    }
}
