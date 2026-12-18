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

    public function testPanoramaCoversFourCardsIncludingPlaceholders(): void
    {
        $media = new MediaEntity();
        $media->setMetaData(['width' => '2060', 'height' => '763']);
        $component = $this->grid($media, 4, '144px');

        $image = $component->imagePresentation($media);

        self::assertSame(['width' => 2060, 'height' => 763], $image['dimensions']);
        self::assertSame([
            'xs' => '308px',
            'sm' => '430px',
            'md' => '324px',
            'lg' => '454px',
            'xl' => '574px',
            'xxl' => '746px',
            'default' => null,
        ], $image['sizes']);
    }

    public function testAutoFitUsesAvailableTracksAndRoundsOnlyAfterScaling(): void
    {
        $media = new MediaEntity();
        foreach ([[1200, 900], [600, 1200]] as [$width, $height]) {
            $media->setMetaData(['width' => $width, 'height' => $height]);
            foreach ([
                [1, 144, 'xxl', '1520px'],
                [2, 144, 'xxl', '752px'],
                [4, 144, 'xs', '152px'],
                [4, '152.5px', 'xs', '320px'],
                [12, '144px', 'xxl', '155px'],
                [12, null, 'xxl', '240px'],
                [12, 'invalid', 'xxl', '240px'],
            ] as [$count, $minimum, $breakpoint, $expected]) {
                $component = $this->grid($media, $count, $minimum);
                self::assertSame($expected, $component->imagePresentation($media)['sizes'][$breakpoint]);
            }
        }

        $media->setMetaData(['width' => 2060, 'height' => 763]);
        $component = $this->grid($media, 3, 144);
        self::assertSame('443px', $component->imagePresentation($media)['sizes']['md']);
    }

    public function testUnusableSlotUsesTheCssMinimum(): void
    {
        $media = new MediaEntity();
        foreach ([null, '', 'bad slot'] as $slotId) {
            $component = $this->grid($media, 4, '144px', $slotId);
            self::assertSame('320px', $component->imagePresentation($media)['sizes']['xs']);
        }
    }

    public function testInvalidDimensionsAreOmittedTogetherAndUseTheCardWidth(): void
    {
        $media = new MediaEntity();
        $component = $this->grid($media, 4, 144);
        foreach ([
            null,
            ['width' => 2060],
            ['height' => 763],
            ['width' => 0, 'height' => 763],
            ['width' => 2060, 'height' => -1],
            ['width' => 2060, 'height' => true],
            ['width' => '2060px', 'height' => 763],
            ['width' => 2060, 'height' => 763.5],
        ] as $metadata) {
            if ($metadata !== null) {
                $media->setMetaData($metadata);
            }
            $image = $component->imagePresentation($media);
            self::assertSame([], $image['dimensions']);
            self::assertSame('368px', $image['sizes']['xxl']);
        }
    }

    public function testRelativeMinimumUsesCoverAwareViewportFallback(): void
    {
        $media = new MediaEntity();
        foreach (['12rem', '8em', '25vw'] as $minimum) {
            $component = $this->grid($media, 4, $minimum);
            $media->setMetaData(['width' => 2060, 'height' => 763]);
            self::assertSame('calc(100vw * 2.025)', $component->imagePresentation($media)['sizes']['default']);
            $media->setMetaData(['width' => 600, 'height' => 1200]);
            self::assertSame('100vw', $component->imagePresentation($media)['sizes']['default']);
        }
    }

    public function testThemeBreakpointsMustBeCompleteAndIncreasingFromZero(): void
    {
        $media = new MediaEntity();
        $component = $this->grid($media, 2, 144);
        $breakpoints = ['xs' => '0', 'sm' => '600', 'md' => 800, 'lg' => 1000, 'xl' => 1200, 'xxl' => 1400];
        $sizes = $component->imagePresentation($media, $breakpoints)['sizes'];
        self::assertSame('252px', $sizes['sm']);
        self::assertSame('652px', $sizes['xxl']);

        $media->setMetaData(['width' => 2060, 'height' => 763]);
        $fallback = array_fill_keys([...array_keys($breakpoints), 'default'], 'calc(100vw * 2.025)');
        foreach ([
            [],
            ['xs' => 1] + $breakpoints,
            ['sm' => 0] + $breakpoints,
            ['sm' => 80] + $breakpoints,
            ['md' => null] + $breakpoints,
            ['lg' => '960px'] + $breakpoints,
            ['xl' => 1000] + $breakpoints,
            ['xxl' => 1100] + $breakpoints,
            ['xxl' => INF] + $breakpoints,
        ] as $invalid) {
            self::assertSame($fallback, $component->imagePresentation($media, $invalid)['sizes']);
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

    private function grid(MediaEntity $media, int $count, string|int|null $minimum, ?string $slotId = 'slot-1'): CategoriesOverview
    {
        $component = new CategoriesOverview();
        $component->itemWidth = $minimum;
        $component->slotId = $slotId;
        $component->categories = [new CategoriesOverviewItem('first', 'Garden', $media)];
        for ($i = 1; $i < $count; ++$i) {
            $component->categories[] = new CategoriesOverviewItem('item-' . $i, 'Category ' . $i);
        }
        $component->postMount([]);

        return $component;
    }
}
