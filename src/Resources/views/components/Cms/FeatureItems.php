<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\FeatureItem;

#[AsTwigComponent]
class FeatureItems
{
    public mixed $title = null;

    /** @var list<FeatureItem> */
    public array $items = [];

    public mixed $itemWidth = null;

    public ?string $slotId = null;

    /** @var array<string, mixed> */
    public array $cva = [];

    /** @param array<string, mixed> $data */
    #[PostMount]
    public function postMount(array $data): void
    {
        $this->title = \is_string($this->title) ? trim($this->title) : null;
        $this->itemWidth = $this->normalizeItemWidth($this->itemWidth);
        if (!preg_match('/^[a-z0-9_-]+$/iD', $this->slotId ?? '')) {
            $this->slotId = null;
        }

        $items = [];
        foreach ($this->items as $item) {
            $title = trim($item->getTitle());
            $description = $item->getDescription();
            if (!preg_match('/\S/u', html_entity_decode(strip_tags($description)))) {
                $description = '';
            }

            $media = $item->getMedia();
            if ($media !== null && trim($media->getUrl()) === '') {
                $media = null;
            }

            if ($title !== '' || $description !== '' || $media !== null) {
                $items[] = new FeatureItem($title, $description, $media);
            }
        }
        $this->items = $items;
    }

    private function normalizeItemWidth(mixed $value): ?string
    {
        $width = \is_int($value) || \is_string($value) ? (int) $value : 0;

        return $width > 0 ? $width . 'px' : null;
    }
}
