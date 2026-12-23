<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Framework\Struct\Struct;

class SliderStruct extends Struct
{
    /** @param list<SliderSlide> $items */
    public function __construct(
        protected array $items = [],
    ) {
    }

    /** @return list<SliderSlide> */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_slider';
    }
}
