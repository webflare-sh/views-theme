<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Framework\Struct\Struct;

class CategoriesOverviewStruct extends Struct
{
    /**
     * @param list<CategoriesOverviewItem> $categories
     */
    public function __construct(
        protected array $categories = [],
    ) {
    }

    /**
     * @return list<CategoriesOverviewItem>
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @param list<CategoriesOverviewItem> $categories
     */
    public function setCategories(array $categories): void
    {
        $this->categories = $categories;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_categories_overview';
    }
}
