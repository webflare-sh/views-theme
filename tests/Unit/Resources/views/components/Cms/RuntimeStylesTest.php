<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use Shopware\Core\Framework\Adapter\Twig\Extension\TwigFeaturesWithInheritanceExtension;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinderInterface;
use Shopware\Storefront\Framework\Twig\TokenParser\ThumbnailTokenParser;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class RuntimeStylesTest extends ComponentRenderTestCase
{
    public function testBlockKeepsPaddingOnItsContainer(): void
    {
        $html = $this->layout(['id' => 'example', 'backgroundColor' => '#123456', 'marginRight' => '12px', 'marginLeft' => '5%']);

        self::assertStringContainsString('data-cms-block-id="example"', $html);
        self::assertStringContainsString('[data-cms-block-id="example"] { --vi-block-bg: #123456; }', $html);
        self::assertStringContainsString('[data-cms-block-id="example"] > .vi-cms-block__container { --vi-block-padding: 0 12px 0 5%; }', $html);
        self::assertStringNotContainsString('style=', $html);
    }

    public function testSectionCombinesColorAndResponsiveSpacing(): void
    {
        $html = $this->layout(['id' => 'example', 'backgroundColor' => 'rgba(0, 0, 0, 0.5)', 'customFields' => [
            'viewsTheme' => ['layout' => ['gap' => ['tablet' => 12]]],
        ]], sectionOnly: true);

        self::assertSame(1, substr_count($html, '<style>'));
        self::assertStringContainsString('[data-cms-section-id="example"] { --vi-section-color: rgba(0, 0, 0, 0.5); }', $html);
        self::assertStringContainsString('@media (min-width: 768px)', $html);
        self::assertStringContainsString('--vi-cms-section-gap: 12px;', $html);
    }

    public function testMissingOrUnsafeValuesProduceNoStyles(): void
    {
        foreach ([
            ['id' => 'example'],
            ['id' => '', 'backgroundColor' => '#abc', 'marginTop' => '10px'],
            ['id' => 'example', 'backgroundColor' => 'red; } body { color: red', 'marginLeft' => '1px;</style>'],
        ] as $values) {
            self::assertStringNotContainsString('<style>', $this->layout($values));
            self::assertStringNotContainsString('<style>', $this->layout($values, sectionOnly: true));
        }
    }

    public function testAppGridIsScopedSeparatelyAndPreservesQuotedAreas(): void
    {
        $grid = '"a b" auto / 1fr 1fr';
        $html = $this->appGrid($grid);
        self::assertStringContainsString('[data-cms-app-block-id="example"] { --vi-app-grid: ' . $grid . '; }', $html);
        self::assertStringNotContainsString('style=', $html);
        self::assertStringNotContainsString('<style>', $this->appGrid('auto; } body { display: none'));
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));
        $twig->addTokenParser(new ThumbnailTokenParser());
        $twig->addExtension(new TwigFeaturesWithInheritanceExtension($this->createStub(TemplateFinderInterface::class)));
        $twig->addFunction(new TwigFunction('theme_config', static fn (): int => 768));
    }

    private function layout(array $values, bool $sectionOnly = false): string
    {
        return $this->renderComponent(
            $sectionOnly
                ? '<twig:ViewsTheme:Cms:Section :section="values">Content</twig:ViewsTheme:Cms:Section>'
                : '<twig:ViewsTheme:Cms:Block :block="values">Content</twig:ViewsTheme:Cms:Block>',
            ['values' => $values + ['slots' => ['elements' => []]]],
            [
                'ViewsTheme:Cms:Section' => ['Cms', 'Section'],
                'ViewsTheme:Cms:Block' => ['Cms', 'Block'],
                'ViewsTheme:Grid' => ['Grid'],
            ],
        );
    }

    private function appGrid(string $grid): string
    {
        return $this->renderComponent(
            "{% include '@Storefront/storefront/block/cms-block-app-renderer.html.twig' %}",
            ['block' => ['id' => 'example', 'customFields' => ['appBlockName' => 'demo', 'slotLayout' => ['grid' => $grid]], 'slots' => []]],
            ['ViewsTheme:Cms:Element' => ['Cms', 'Element'], 'ViewsTheme:Cms:AppGrid' => ['Cms', 'AppGrid']],
        );
    }
}
