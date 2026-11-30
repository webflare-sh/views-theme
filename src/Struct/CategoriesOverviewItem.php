<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;

class CategoriesOverviewItem extends Struct
{
    public function __construct(
        protected string $id,
        protected string $name,
        protected ?MediaEntity $media = null,
        protected ?string $url = null,
        protected bool $linkNewTab = false,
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

    public function getMedia(): ?MediaEntity
    {
        return $this->media;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function isLinkNewTab(): bool
    {
        return $this->linkNewTab;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_categories_overview_item';
    }
}
