<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;

class FeatureItem extends Struct
{
    public function __construct(
        protected string $title = '',
        protected string $description = '',
        protected ?MediaEntity $media = null,
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getMedia(): ?MediaEntity
    {
        return $this->media;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_feature_item';
    }
}
