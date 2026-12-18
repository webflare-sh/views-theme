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

    public function testClosedPopoverHideLivesOutsideReducedMotion(): void
    {
        $group = $this->splitMotion($this->source('views/components/Filter/Group.css'));

        self::assertMatchesRegularExpression(
            '/\.vi-filter-group-body\[popover\]:popover-open,\s*\.vi-filter-group-body:not\(\[popover\]\):not\(\[hidden\]\)\s*\{[^}]*display:\s*flex\s*;[^}]*flex-direction:\s*column\s*;/s',
            $group['rest'],
        );
        self::assertDoesNotMatchRegularExpression('/\.vi-filter-group-body\s*\{[^}]*display:\s*flex/', $group['rest']);
        self::assertDoesNotMatchRegularExpression('/display\s*:\s*flex\s*!important/', $group['rest']);
        self::assertMatchesRegularExpression('/&:not\(:popover-open\)\s*\{[^}]*--vi-filter-opacity:\s*0\s*;[^}]*--vi-filter-visibility:\s*hidden\s*;/s', $group['rest']);
        self::assertMatchesRegularExpression('/&:popover-open\s*\{[^}]*--vi-filter-opacity:\s*1\s*;/s', $group['rest']);
        self::assertDoesNotMatchRegularExpression('/&:not\(:popover-open\)/', $group['motion']);
        self::assertMatchesRegularExpression('/transition\s*:/', $group['motion']);
        self::assertStringContainsString('@starting-style', $group['motion']);

        $cva = $this->source('views/components/Filter/Group/Collapse.cva.twig');
        foreach (self::DISPLAY_UTILITIES as $utility) {
            self::assertStringNotContainsString($utility, $cva);
        }
    }

    public function testDropdownClosedOpacityLivesOutsideReducedMotion(): void
    {
        $dropdown = $this->splitMotion($this->source('views/components/Dropdown.css'));
        $cva = $this->source('views/components/Dropdown.cva.twig');

        self::assertMatchesRegularExpression('/&:not\(:popover-open\)\s*\{[^}]*--vi-dropdown-opacity:\s*0\s*;/s', $dropdown['rest']);
        self::assertMatchesRegularExpression('/&:popover-open\s*\{[^}]*--vi-dropdown-opacity:\s*1\s*;/s', $dropdown['rest']);
        self::assertDoesNotMatchRegularExpression('/&:not\(:popover-open\)/', $dropdown['motion']);
        self::assertMatchesRegularExpression('/transition\s*:/', $dropdown['motion']);
        self::assertStringContainsString('@starting-style', $dropdown['motion']);
        foreach (self::DISPLAY_UTILITIES as $utility) {
            self::assertDoesNotMatchRegularExpression('/\b' . preg_quote($utility, '/') . '\b/', $cva);
        }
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

    private function source(string $relative): string
    {
        $path = \dirname(__DIR__, 6) . '/src/Resources/' . $relative;
        $source = file_get_contents($path);
        self::assertIsString($source);

        return $source;
    }

    /**
     * @return array{rest: string, motion: string}
     */
    private function splitMotion(string $css): array
    {
        $marker = '@media (prefers-reduced-motion: no-preference)';
        $start = strpos($css, $marker);
        self::assertNotFalse($start);
        $open = strpos($css, '{', $start);
        self::assertNotFalse($open);

        $depth = 0;
        $end = $open;
        $length = \strlen($css);
        for ($i = $open; $i < $length; $i++) {
            if ($css[$i] === '{') {
                $depth++;
            } elseif ($css[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    $end = $i;
                    break;
                }
            }
        }

        return [
            'rest' => substr($css, 0, $start) . substr($css, $end + 1),
            'motion' => substr($css, $start, $end - $start + 1),
        ];
    }
}
