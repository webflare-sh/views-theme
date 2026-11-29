<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Framework\Struct\Struct;

class ProductGroupsTabStruct extends Struct
{
    /**
     * @param list<ProductGroupsTabItem> $tabs
     */
    public function __construct(
        protected array $tabs = [],
    ) {
    }

    /**
     * @return list<ProductGroupsTabItem>
     */
    public function getTabs(): array
    {
        return $this->tabs;
    }

    /**
     * @param list<ProductGroupsTabItem> $tabs
     */
    public function setTabs(array $tabs): void
    {
        $this->tabs = $tabs;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_product_groups_tab';
    }
}
