<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Service\CmsItemWidth;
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
        $this->itemWidth = CmsItemWidth::normalize($this->itemWidth);
        if (!preg_match('/^[a-z0-9_-]+$/iD', $this->slotId ?? '')) {
            $this->slotId = null;
        }
    }
}
