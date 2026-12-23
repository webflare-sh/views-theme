<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Framework\Struct\Struct;

class FeatureItemsStruct extends Struct
{
    /** @param list<FeatureItem> $items */
    public function __construct(
        protected array $items = [],
    ) {
    }

    /** @return list<FeatureItem> */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_feature_items';
    }
}
