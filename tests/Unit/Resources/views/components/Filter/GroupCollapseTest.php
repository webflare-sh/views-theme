<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Filter;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class GroupCollapseTest extends ComponentRenderTestCase
{
    private const DISPLAY_UTILITIES = [
        'd-flex',
        'd-inline-flex',
        'd-grid',
        'd-block',
        'd-inline-block',
        'd-inline',
        'd-none',
    ];

    public function testBarPopoverRootHasNoDisplayUtility(): void
    {
        $html = $this->renderCollapse('bar');

        self::assertMatchesRegularExpression('/\spopover="auto"/', $html);
        self::assertDoesNotMatchRegularExpression('/\shidden(?:="[^"]*")?(?=[\s>])/', $html);
        self::assertStringContainsString('position-anchor:', $html);
        self::assertMatchesRegularExpression('/>\s*body\s*</', $html);
        $this->assertNoDisplayUtility($this->rootClasses($html));
    }

    public function testStackedBodyUsesHiddenWithoutADisplayUtility(): void
    {
        $html = $this->renderCollapse('stacked');

        self::assertDoesNotMatchRegularExpression('/\spopover=/', $html);
        self::assertMatchesRegularExpression('/\shidden(?:="[^"]*")?(?=[\s>])/', $html);
        self::assertStringNotContainsString('position-anchor:', $html);
        $this->assertNoDisplayUtility($this->rootClasses($html));
    }

    private function renderCollapse(string $layout): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Filter:Group:Collapse id="vi-filter-group-1" :layout="layout">body</twig:ViewsTheme:Filter:Group:Collapse>',
            ['layout' => $layout],
            [
                'ViewsTheme:Filter:Group:Collapse' => ['Filter', 'Group', 'Collapse'],
            ],
        );
    }

    /**
     * @return list<string>
     */
    private function rootClasses(string $html): array
    {
        self::assertSame(1, preg_match('/<div\b[^>]*\bclass="([^"]*)"/', $html, $match));

        return preg_split('/\s+/', trim($match[1])) ?: [];
    }

    /**
     * @param list<string> $classes
     */
    private function assertNoDisplayUtility(array $classes): void
    {
        self::assertContains('vi-filter-group-body', $classes);
        foreach (self::DISPLAY_UTILITIES as $utility) {
            self::assertNotContains($utility, $classes);
        }
    }
}
