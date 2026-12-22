<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Skip;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class TargetTest extends ComponentRenderTestCase
{
    public function testMatchesTheCoreSkipLink(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Skip:Target targetId="block-1" snippet="component.cms.productGallery.skipProductGallery" />',
            [],
            ['ViewsTheme:Skip:Target' => ['Skip', 'Target']],
        );

        self::assertMatchesRegularExpression(
            '/<a\b[^>]*\bhref="#content-after-target-block-1"[^>]*>\s*component\.cms\.productGallery\.skipProductGallery\s*<\/a>/',
            $html,
        );
        self::assertStringContainsString('vi-skip-target', $html);
        self::assertStringContainsString('skip-target', $html);
        self::assertStringContainsString('visually-hidden-focusable', $html);
        self::assertStringContainsString('overflow-hidden', $html);
        self::assertStringContainsString('position-absolute', $html);
        self::assertStringContainsString('top-0', $html);
        self::assertStringContainsString('start-0', $html);
    }

    public function testDefaultsToTheGenericSnippet(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Skip:Target targetId="main" />',
            [],
            ['ViewsTheme:Skip:Target' => ['Skip', 'Target']],
        );

        self::assertStringContainsString('href="#content-after-target-main"', $html);
        self::assertStringContainsString('general.skipThisElement', $html);
    }
}
