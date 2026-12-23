<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Uuid\Uuid;

final class CmsMedia
{
    public static function id(mixed $value): ?string
    {
        return \is_string($value) && Uuid::isValid($value) ? $value : null;
    }

    public static function publicImage(mixed $media): ?MediaEntity
    {
        if (!$media instanceof MediaEntity
            || $media->isPrivate()
            || $media->isSpatial()
            || trim($media->getUrl()) === ''
            || !preg_match('~^image/[a-z0-9.+-]+$~iD', (string) $media->getMimeType())
        ) {
            return null;
        }

        return $media;
    }
}
