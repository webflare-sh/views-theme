<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Twig;

use DOMDocument;
use DOMXPath;
use Twig\Environment;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class ChildThemeOverrideTest extends ComponentRenderTestCase
{
    public function testChildFooterReplacesNestedTitleInsideParentNewsletterGrid(): void
    {
        $html = $this->renderComponent(
            "{% include '@Storefront/storefront/layout/footer/footer.html.twig' %}",
            [],
            [
                'ViewsTheme:Page:Footer:Newsletter' => ['Page', 'Footer', 'Newsletter'],
                'ViewsTheme:Grid' => ['Grid'],
                'ViewsTheme:Newsletter:Form' => 'form',
            ],
            ['form' => '<form></form>'],
        );

        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html));
        $xpath = new DOMXPath($document);
        $grid = '//div[contains(concat(" ", normalize-space(@class), " "), " vi-footer-newsletter ")]'
            . '/div[contains(concat(" ", normalize-space(@class), " "), " vi-grid ")]';
        self::assertCount(1, $xpath->query($grid . '//h2[normalize-space()="Child newsletter"]'));
        self::assertCount(1, $xpath->query($grid . '//p[normalize-space()="footer.newsletter"]'));
        self::assertCount(1, $xpath->query($grid . '/form'));
        self::assertStringNotContainsString('footer.newsletterHeadline', $html);
    }

    public function testParentAlertUsesChildSiblingVariants(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Alert type="warning" content="Notice" />',
            [],
            ['ViewsTheme:Alert' => ['Alert']],
        );

        self::assertStringContainsString('role="alert"', $html);
        self::assertStringContainsString('Notice', $html);
        self::assertStringContainsString('class="vi-child-alert child-warning"', $html);
        self::assertStringNotContainsString('alert-warning', $html);
    }

    public function testCvaFromFileResolvesTheSameChildDefinitionByName(): void
    {
        $classes = $this->renderComponent(
            "{% do vi_cva_from_file({}, 'Alert') %}{{ vi_class('root', { type: 'info' }) }}",
            [],
            [],
        );

        self::assertSame('vi-child-alert child-info', $classes);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        parent::extendEnvironment($twig);

        $chain = $twig->getLoader();
        self::assertInstanceOf(ChainLoader::class, $chain);
        foreach ($chain->getLoaders() as $loader) {
            if ($loader instanceof FilesystemLoader) {
                $loader->prependPath(__DIR__ . '/Fixtures/ChildTheme', 'ViewsTheme');
                $loader->prependPath(__DIR__ . '/Fixtures/ChildTheme', 'Storefront');
            }
        }
    }
}
