<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Service;

final class CmsItemWidth
{
    public static function normalize(mixed $value): ?string
    {
        if (!\is_string($value) && !\is_int($value)) {
            return null;
        }

        if (!preg_match('/^(\d+(?:\.\d+)?)(px|rem|em|vw)?$/iD', trim((string) $value), $matches)
            || (float) $matches[1] <= 0
        ) {
            return null;
        }

        return $matches[1] . strtolower($matches[2] ?? 'px');
    }
}
