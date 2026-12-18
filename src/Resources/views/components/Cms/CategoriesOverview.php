<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Shopware\Core\Content\Media\MediaEntity;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;

#[AsTwigComponent]
class CategoriesOverview
{
    public const DEFAULT_ITEM_WIDTH = '220px';

    private const ITEM_WIDTH_PATTERN = '/^(\d+(?:\.\d+)?)(px|rem|em|vw)?$/i';
    private const DEFAULT_BREAKPOINTS = [
        'xs' => 0,
        'sm' => 520,
        'md' => 768,
        'lg' => 1024,
        'xl' => 1260,
        'xxl' => 1600,
    ];
    private const XS_CONTAINER_WIDTH = 360;
    private const CONTAINER_GUTTER = 40;
    private const GRID_GAP = 16;
    private const IMAGE_ASPECT_RATIO = 4 / 3;

    public ?string $title = null;

    /**
     * Iterable of `CategoriesOverviewItem` entries from `element.data.categories`.
     */
    public mixed $categories = [];

    /**
     * Minimum item width (`220px`, `220`, `16rem`). Invalid values fall back to the CSS default.
     */
    public string|int|null $itemWidth = null;

    public ?string $slotId = null;

    public ?string $skipTarget = null;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    /**
     * @var list<CategoriesOverviewItem>
     */
    public array $items = [];

    public bool $visible = false;

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $title = $this->title !== null ? trim($this->title) : '';
        $this->title = $title !== '' ? $title : null;

        if (!preg_match('/^[a-z0-9_-]+$/iD', $this->slotId ?? '')) {
            $this->slotId = null;
        }

        $this->itemWidth = $this->normalizeItemWidth($this->itemWidth);
        $this->items = $this->buildItems($this->categories);
        $this->visible = $this->items !== [];
    }

    /**
     * @param array<string, mixed> $breakpoints
     *
     * @return array{sizes: array<string, string|null>, dimensions: array{width: int, height: int}|array{}}
     */
    public function imagePresentation(MediaEntity $media, array $breakpoints = self::DEFAULT_BREAKPOINTS): array
    {
        $dimensions = $this->imageDimensions($media);

        return [
            'sizes' => $this->imageSizes($dimensions, $breakpoints),
            'dimensions' => $dimensions,
        ];
    }

    /**
     * @return array{width: int, height: int}|array{}
     */
    private function imageDimensions(MediaEntity $media): array
    {
        $metadata = $media->getMetaData();
        if (!is_numeric($metadata['width'] ?? null) || !is_numeric($metadata['height'] ?? null)) {
            return [];
        }

        $width = filter_var($metadata['width'], FILTER_VALIDATE_INT);
        $height = filter_var($metadata['height'], FILTER_VALIDATE_INT);
        if ($width > 0 && $height > 0) {
            return ['width' => $width, 'height' => $height];
        }

        return [];
    }

    /**
     * @param array{width: int, height: int}|array{} $dimensions
     * @param array<string, mixed> $breakpoints
     *
     * @return array<string, string|null>
     */
    private function imageSizes(array $dimensions, array $breakpoints): array
    {
        $multiplier = $dimensions === []
            ? 1
            : max(1, $dimensions['width'] / $dimensions['height'] / self::IMAGE_ASPECT_RATIO);
        $minimumWidth = $this->slotId && $this->itemWidth ? (string) $this->itemWidth : self::DEFAULT_ITEM_WIDTH;
        if (!str_ends_with($minimumWidth, 'px')) {
            return $this->fallbackSizes($multiplier);
        }

        $sizes = [];
        $previous = 0;
        foreach (array_keys(self::DEFAULT_BREAKPOINTS) as $key) {
            $breakpoint = $breakpoints[$key] ?? null;
            if (
                !is_numeric($breakpoint)
                || !is_finite((float) $breakpoint)
                || ($key === 'xs' ? (float) $breakpoint !== 0.0 : $breakpoint <= $previous)
            ) {
                return $this->fallbackSizes($multiplier);
            }

            $previous = $breakpoint;
            $container = $key === 'xs' ? self::XS_CONTAINER_WIDTH : $breakpoint - self::CONTAINER_GUTTER;
            if ($container <= self::CONTAINER_GUTTER) {
                return $this->fallbackSizes($multiplier);
            }

            $cardWidth = $this->cardWidth($container - self::CONTAINER_GUTTER, (float) $minimumWidth);
            $sizes[$key] = ceil($cardWidth * $multiplier) . 'px';
        }

        $sizes['default'] = null;

        return $sizes;
    }

    private function cardWidth(float $availableWidth, float $minimumWidth): float
    {
        $capacity = floor(($availableWidth + self::GRID_GAP) / ($minimumWidth + self::GRID_GAP));
        $columns = max(1, min(count($this->items), $capacity));

        return ($availableWidth - ($columns - 1) * self::GRID_GAP) / $columns;
    }

    /**
     * @return array<string, string>
     */
    private function fallbackSizes(float $multiplier): array
    {
        $size = $multiplier > 1 ? sprintf('calc(100vw * %.3F)', ceil($multiplier * 1000) / 1000) : '100vw';

        return array_fill_keys([...array_keys(self::DEFAULT_BREAKPOINTS), 'default'], $size);
    }

    private function normalizeItemWidth(string|int|null $itemWidth): ?string
    {
        $itemWidth = trim((string) $itemWidth);
        if (!preg_match(self::ITEM_WIDTH_PATTERN, $itemWidth, $matches) || (float) $matches[1] <= 0) {
            return null;
        }

        return $matches[1] . strtolower(($matches[2] ?? '') ?: 'px');
    }

    /**
     * @return list<CategoriesOverviewItem>
     */
    private function buildItems(mixed $categories): array
    {
        if (!is_iterable($categories)) {
            return [];
        }

        $items = [];
        foreach ($categories as $item) {
            if ($item instanceof CategoriesOverviewItem) {
                $items[] = $item;
            }
        }

        return $items;
    }
}
