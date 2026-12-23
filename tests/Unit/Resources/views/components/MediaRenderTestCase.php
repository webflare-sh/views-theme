<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Composer\InstalledVersions;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailCollection;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Adapter\Twig\Extension\NodeExtension;
use Shopware\Core\Framework\Adapter\Twig\Extension\SwSanitizeTwigFilter;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinder;
use Shopware\Core\Framework\Adapter\Twig\TemplateScopeDetector;
use Shopware\Core\Framework\Util\HtmlSanitizer;
use Shopware\Storefront\Framework\Twig\TokenParser\ThumbnailTokenParser;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

abstract class MediaRenderTestCase extends ComponentRenderTestCase
{
    protected function sanitizeFilter(): TwigFilter
    {
        $extension = new SwSanitizeTwigFilter(new HtmlSanitizer(cacheEnabled: false, sets: [
            'basic' => [
                'tags' => ['a', 'b', 'blockquote', 'br', 'div', 'em', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'i', 'li', 'ol', 'p', 's', 'span', 'strong', 'sub', 'sup', 'u', 'ul'],
                'attributes' => ['href', 'title'],
            ],
        ]));

        return new TwigFilter(
            'sw_sanitize',
            static fn (?string $text, ?array $options = [], bool $override = false): string => $extension->sanitize($text, $options, $override),
            ['is_safe' => ['html']],
        );
    }

    protected function extendEnvironment(Environment $twig): void
    {
        parent::extendEnvironment($twig);
        $loader = new FilesystemLoader();
        $loader->addPath(InstalledVersions::getInstallPath('shopware/storefront') . '/Resources/views', 'Storefront');
        $twig->getLoader()->addLoader($loader);
        $finder = $this->createStub(TemplateFinder::class);
        $finder->method('find')->willReturnArgument(0);
        $twig->addExtension(new NodeExtension($finder, $this->createStub(TemplateScopeDetector::class)));
        $twig->addTokenParser(new ThumbnailTokenParser());
        $twig->addFunction(new TwigFunction('theme_config', static fn (string $key): int => [
            'breakpoint.xs' => 0, 'breakpoint.sm' => 520, 'breakpoint.md' => 768,
            'breakpoint.lg' => 1024, 'breakpoint.xl' => 1260, 'breakpoint.xxl' => 1600,
        ][$key]));
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (MediaEntity $media): string => $media->getUrl()));
        $twig->addFilter(new TwigFilter('sw_encode_url', static fn (string $url): string => $url));
    }

    protected function image(): MediaEntity
    {
        $thumbnail = new MediaThumbnailEntity();
        $thumbnail->setId('thumbnail');
        $thumbnail->setWidth(800);
        $thumbnail->setUrl('/thumbnail.jpg');
        $media = new MediaEntity();
        $media->setUrl('/original.jpg');
        $media->setTranslated(['alt' => 'Flowers', 'title' => 'Spring']);
        $media->setThumbnails(new MediaThumbnailCollection([$thumbnail]));

        return $media;
    }

    protected function assertClasses(string $html, string $selector, string ...$expected): void
    {
        preg_match_all('/class="([^"]+)"/', $html, $matches);
        foreach ($matches[1] as $value) {
            $classes = explode(' ', $value);
            if (in_array($selector, $classes, true)) {
                foreach ($expected as $class) {
                    self::assertContains($class, $classes, $selector);
                }

                return;
            }
        }

        self::fail('Missing class ' . $selector);
    }
}
