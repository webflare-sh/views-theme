<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Media\MediaEntity;
use Webflare\ViewsTheme\Resources\views\components\Cms\CategoriesOverview;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;

final class CategoriesOverviewTest extends TestCase
{
    public function testTrimsTitleAndFiltersCategoryItems(): void
    {
        $media = new MediaEntity();
        $media->setId('media-1');

        $first = new CategoriesOverviewItem('cat-1', 'Electronics', $media, '/electronics/');
        $second = new CategoriesOverviewItem('cat-2', 'Garden', null, '/garden/', true);

        $component = new CategoriesOverview();
        $component->title = '  Featured categories  ';
        $component->categories = [$first, 'ignored', $second];
        $component->postMount([]);

        self::assertTrue($component->visible);
        self::assertSame('Featured categories', $component->title);
        self::assertSame([$first, $second], $component->items);
    }

    public function testBlankTitleNormalizesToNullForSnippetFallback(): void
    {
        $item = new CategoriesOverviewItem('cat-1', 'Electronics', null, '/electronics/');

        $component = new CategoriesOverview();
        $component->title = '   ';
        $component->categories = [$item];
        $component->postMount([]);

        self::assertTrue($component->visible);
        self::assertNull($component->title);
        self::assertSame([$item], $component->items);
    }

    public function testNormalizesItemWidthAndDropsInvalidValues(): void
    {
        $item = new CategoriesOverviewItem('cat-1', 'Electronics', null, '/electronics/');

        foreach ([
            ['280px', '280px'],
            ['  240  ', '240px'],
            [300, '300px'],
            ['18REM', '18rem'],
            ['0px', null],
            ['-10px', null],
            ['calc(100% - 10px)', null],
            ['   ', null],
            [null, null],
        ] as [$input, $expected]) {
            $component = new CategoriesOverview();
            $component->categories = [$item];
            $component->itemWidth = $input;
            $component->slotId = 'slot-1';
            $component->postMount([]);

            self::assertSame($expected, $component->itemWidth);
            self::assertSame('slot-1', $component->slotId);
        }
    }

    public function testInvisibleWhenNoValidCategories(): void
    {
        foreach ([null, [], ['invalid']] as $input) {
            $component = new CategoriesOverview();
            $component->title = null;
            $component->categories = $input;
            $component->postMount([]);

            self::assertFalse($component->visible);
            self::assertSame([], $component->items);
        }
    }
}
