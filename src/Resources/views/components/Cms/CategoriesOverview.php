<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;

#[AsTwigComponent]
class CategoriesOverview
{
    public const DEFAULT_ITEM_WIDTH = '220px';

    private const ITEM_WIDTH_PATTERN = '/^(\d+(?:\.\d+)?)(px|rem|em|vw)?$/i';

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

        $this->itemWidth = $this->normalizeItemWidth($this->itemWidth);
        $this->items = $this->buildItems($this->categories);
        $this->visible = $this->items !== [];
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
