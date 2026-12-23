<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;

class NewsletterStruct extends Struct
{
    protected ?MediaEntity $media = null;
    protected ?string $backgroundColor = null;

    public function __construct(?string $backgroundColor = null)
    {
        if ($backgroundColor !== null && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $backgroundColor)) {
            $this->backgroundColor = $backgroundColor;
        }
    }

    public function getBackgroundColor(): ?string
    {
        return $this->backgroundColor;
    }

    public function getTextColor(): ?string
    {
        if ($this->backgroundColor === null) {
            return null;
        }

        // Compare black and white contrast ratios using WCAG relative luminance.
        $hex = substr($this->backgroundColor, 1);
        $channels = str_split($hex, \strlen($hex) === 3 ? 1 : 2);
        [$red, $green, $blue] = array_map(static function (string $channel): float {
            $value = hexdec(\strlen($channel) === 1 ? $channel . $channel : $channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);
        $luminance = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;

        return ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000' : '#fff';
    }

    public function getMedia(): ?MediaEntity
    {
        return $this->media;
    }

    public function setMedia(?MediaEntity $media): void
    {
        $this->media = $media;
    }

    public function getApiAlias(): string
    {
        return 'views_theme_cms_newsletter';
    }
}
