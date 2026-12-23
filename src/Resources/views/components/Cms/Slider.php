<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\SliderSlide;

#[AsTwigComponent]
class Slider
{
    private const DEFAULT_INTERVAL = 5000;

    /** @var list<SliderSlide> */
    public array $items = [];

    /** @var array<int, string> */
    public array $backgroundColors = [];

    public mixed $aspectRatio = [];

    public mixed $maxHeight = [];

    public mixed $autoplay = false;

    public mixed $autoplayInterval = self::DEFAULT_INTERVAL;

    public ?string $slotId = null;

    public ?string $skipTarget = null;

    /** @var array<string, mixed> */
    public array $cva = [];

    /** @param array<string, mixed> $data */
    #[PostMount]
    public function postMount(array $data): void
    {
        $this->items = array_values(array_filter(
            $this->items,
            static fn (mixed $item): bool => $item instanceof SliderSlide && $item->isRenderable(),
        ));
        $this->autoplay = $this->autoplay === true && \count($this->items) > 1;
        if (!\is_int($this->autoplayInterval) || $this->autoplayInterval < 1 || $this->autoplayInterval > 2147483647) {
            $this->autoplayInterval = self::DEFAULT_INTERVAL;
        }

        if (!preg_match('/^[a-z0-9_-]+$/iD', $this->slotId ?? '')) {
            $this->slotId = null;
        }
        if (!preg_match('/^[a-z0-9_-]+$/iD', $this->skipTarget ?? '')) {
            $this->skipTarget = $this->slotId;
        }

        $this->backgroundColors = [];
        if ($this->slotId !== null) {
            foreach ($this->items as $index => $slide) {
                $color = $slide->getBackgroundColor();
                if ($color !== null) {
                    $this->backgroundColors[$index] = $color;
                }
            }
        }

        $configured = \is_array($this->aspectRatio) ? $this->aspectRatio : [];
        $limits = \is_array($this->maxHeight) ? $this->maxHeight : [];
        $ratios = [];
        $this->maxHeight = [];
        foreach (['mobile', 'tablet', 'desktop'] as $viewport) {
            $limit = $limits[$viewport] ?? null;
            $auto = \is_array($limit) ? ($limit['auto'] ?? false) === true : $limit === 'auto';
            $pixels = \is_array($limit) ? ($limit['pixels'] ?? null) : $limit;
            if ($auto) {
                $this->maxHeight[$viewport] = 'none';
            } elseif (\is_int($pixels) && $pixels > 0) {
                $this->maxHeight[$viewport] = $pixels . 'px';
            }

            $pair = $configured[$viewport] ?? null;
            if (!\is_array($pair)) {
                continue;
            }
            $width = $pair['width'] ?? null;
            $height = $pair['height'] ?? null;
            if (\is_int($width) && $width > 0 && \is_int($height) && $height > 0) {
                $ratios[$viewport] = $width . ' / ' . $height;
            }
        }
        $this->aspectRatio = $ratios;
    }
}
