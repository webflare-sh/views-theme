<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;

#[AsTwigComponent]
class CategoriesOverview
{
    public ?string $title = null;

    /**
     * Iterable of `CategoriesOverviewItem` entries from `element.data.categories`.
     */
    public mixed $categories = [];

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

        $this->items = $this->buildItems($this->categories);
        $this->visible = $this->items !== [];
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
