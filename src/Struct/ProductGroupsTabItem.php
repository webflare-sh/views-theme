<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Framework\Struct\Struct;

class ProductGroupsTabItem extends Struct
{
    public const SOURCE_PRODUCT_STREAM = 'product_stream';
    public const SOURCE_CATEGORY = 'category';

    public function __construct(
        protected string $id,
        protected string $name,
        protected string $sourceType,
        protected ProductCollection $products,
        protected ?string $categoryId = null,
        protected bool $showCategoryButton = false,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function getProducts(): ProductCollection
    {
        return $this->products;
    }

    public function getCategoryId(): ?string
    {
        return $this->categoryId;
    }

    public function isShowCategoryButton(): bool
    {
        return $this->showCategoryButton;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_product_groups_tab_item';
    }
}
