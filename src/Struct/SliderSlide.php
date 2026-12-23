<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;
use Webflare\ViewsTheme\Cms\CmsMedia;

class SliderSlide extends Struct
{
    /** @param array{mobile?: ?MediaEntity, tablet?: ?MediaEntity, desktop?: ?MediaEntity} $media */
    public function __construct(
        protected string $id,
        protected string $title,
        protected string $headingTag,
        protected string $description,
        protected array $media,
        protected ?string $url = null,
        protected bool $newTab = false,
        protected string $linkStyle = 'full',
        protected string $buttonLabel = '',
        protected ?string $backgroundColor = null,
        protected string $alignment = 'start',
    ) {
        $this->title = self::trimText($title);
        $this->description = self::trimText($description);
        $this->buttonLabel = self::trimText($buttonLabel);
        $this->headingTag = preg_match('/^h[1-6]$/D', $headingTag) ? $headingTag : 'h2';
        $this->alignment = \in_array($alignment, ['start', 'center', 'end'], true) ? $alignment : 'start';
        $this->media = [
            'mobile' => CmsMedia::publicImage($media['mobile'] ?? null),
            'tablet' => CmsMedia::publicImage($media['tablet'] ?? null),
            'desktop' => CmsMedia::publicImage($media['desktop'] ?? null),
        ];
        if (array_filter($this->media) || $backgroundColor === '') {
            $this->backgroundColor = null;
        }
    }

    public function getBackgroundColor(): ?string
    {
        return $this->backgroundColor;
    }

    public function isRenderable(): bool
    {
        return $this->title !== '';
    }

    /** @return array{mobile: ?MediaEntity, tablet: ?MediaEntity, desktop: ?MediaEntity} */
    public function getEffectiveMedia(): array
    {
        $mobile = $this->media['mobile'] ?? $this->media['tablet'] ?? $this->media['desktop'];
        $tablet = $this->media['tablet'] ?? $mobile;

        return ['mobile' => $mobile, 'tablet' => $tablet, 'desktop' => $this->media['desktop'] ?? $tablet];
    }

    /** @return array<string, ?MediaEntity> */
    public function getMedia(): array
    {
        return $this->media;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getHeadingTag(): string
    {
        return $this->headingTag;
    }

    public function getAlignment(): string
    {
        return $this->alignment;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getNewTab(): bool
    {
        return $this->newTab;
    }

    public function getLinkStyle(): string
    {
        return $this->linkStyle;
    }

    public function getButtonLabel(): string
    {
        return $this->buttonLabel;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_slider_slide';
    }

    private static function trimText(string $text): string
    {
        return preg_replace('/^\s+|\s+$/u', '', $text) ?? '';
    }
}
