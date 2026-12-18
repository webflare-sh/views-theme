<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use Composer\InstalledVersions;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailCollection;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaType\SpatialObjectType;
use Shopware\Core\Framework\Adapter\Twig\Extension\NodeExtension;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinder;
use Shopware\Core\Framework\Adapter\Twig\TemplateScopeDetector;
use Shopware\Storefront\Framework\Twig\TokenParser\ThumbnailTokenParser;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Cms\CategoriesOverview;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class CategoriesOverviewRenderTest extends ComponentRenderTestCase
{
    private array $breakpoints = [
        'breakpoint.xs' => 0,
        'breakpoint.sm' => 520,
        'breakpoint.md' => 768,
        'breakpoint.lg' => 1024,
        'breakpoint.xl' => 1260,
        'breakpoint.xxl' => 1600,
    ];

    public function testRendersResponsiveThumbnailsAndPreservesCardMarkup(): void
    {
        $html = $this->overview([
            new CategoriesOverviewItem('garden', 'Garden', $this->media(), '/garden/', true),
            new CategoriesOverviewItem('home', 'Home'),
            new CategoriesOverviewItem('office', 'Office'),
            new CategoriesOverviewItem('kitchen', 'Kitchen'),
        ]);

        self::assertStringContainsString('data-component="ViewsTheme:Cms:CategoriesOverview"', $html);
        self::assertStringContainsString('id="overview"', $html);
        self::assertStringContainsString('href="#content-after-target-block"', $html);
        self::assertStringContainsString('id="content-after-target-block"', $html);
        self::assertStringContainsString('[data-cms-element-id="slot"] { --vi-categories-overview-item-w: 144px; }', $html);
        self::assertSame(4, substr_count($html, 'role="listitem"'));
        self::assertStringContainsString('href="/garden/"', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('rel="noopener noreferrer"', $html);
        self::assertStringContainsString('class="vi-cms-categories-overview__image w-100 h-100 d-block"', $html);
        self::assertStringContainsString('srcset="/thumbnail.jpg 800w"', $html);
        self::assertStringContainsString(
            'sizes="(min-width: 1600px) 746px, (min-width: 1260px) 574px, (min-width: 1024px) 454px, '
            . '(min-width: 768px) 324px, (min-width: 520px) 430px, (min-width: 0px) 308px, 100vw"',
            $html,
        );
        self::assertStringContainsString('width="2060"', $html);
        self::assertStringContainsString('height="763"', $html);
        self::assertStringContainsString('alt="Garden" title="Garden" loading="lazy"', $html);
    }

    public function testInvalidSlotLeavesBothGridAndImageAtTheDefaultMinimum(): void
    {
        $media = $this->media();
        $media->setMetaData([]);
        $html = $this->overview([
            new CategoriesOverviewItem('garden', 'Garden', $media),
            new CategoriesOverviewItem('home', 'Home'),
        ], 'bad slot');

        self::assertStringNotContainsString('<style>', $html);
        self::assertStringContainsString('(min-width: 0px) 320px, 100vw', $html);
    }

    public function testMissingThemeConfigurationUsesUnconditionalSizes(): void
    {
        $this->breakpoints = [];
        $html = $this->overview([new CategoriesOverviewItem('garden', 'Garden', $this->media())]);

        self::assertStringContainsString('sizes="calc(100vw * 2.025)"', $html);
        self::assertStringNotContainsString('min-width:', $html);
    }

    public function testOriginalImageWithoutThumbnailsOrCompleteDimensions(): void
    {
        $media = $this->media();
        $media->setThumbnails(new MediaThumbnailCollection());
        $media->setMetaData(['width' => 2060]);
        $media->setTranslated(['alt' => 'Flowers', 'title' => 'Spring']);
        $html = $this->overview([new CategoriesOverviewItem('garden', 'Garden', $media)]);

        self::assertStringContainsString('src="/original.jpg"', $html);
        self::assertStringContainsString('alt="Flowers" title="Spring" loading="lazy"', $html);
        foreach (['srcset', 'sizes', 'width', 'height'] as $attribute) {
            self::assertStringNotContainsString($attribute . '="', $html);
        }
    }

    public function testMissingAndSpatialMediaKeepPlaceholders(): void
    {
        $spatial = $this->media();
        $spatial->setMediaType(new SpatialObjectType());
        $html = $this->overview([
            new CategoriesOverviewItem('garden', 'Garden', $spatial),
            new CategoriesOverviewItem('office', 'Office'),
        ]);

        self::assertSame(2, substr_count($html, 'vi-cms-categories-overview__placeholder'));
        self::assertSame(2, substr_count($html, 'aria-hidden="true"'));
        self::assertStringNotContainsString('<img', $html);
        self::assertSame('', trim($this->overview([])));
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->enableStrictVariables();
        $loader = new FilesystemLoader();
        $loader->addPath(InstalledVersions::getInstallPath('shopware/storefront') . '/Resources/views', 'Storefront');
        $twig->getLoader()->addLoader($loader);

        $finder = $this->createStub(TemplateFinder::class);
        $finder->method('find')->willReturnArgument(0);
        $twig->addExtension(new NodeExtension($finder, $this->createStub(TemplateScopeDetector::class)));
        $twig->addTokenParser(new ThumbnailTokenParser());
        $twig->addFunction(new TwigFunction('theme_config', fn (string $key): ?int => $this->breakpoints[$key] ?? null));
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (MediaEntity $media): string => $media->getUrl()));
        $twig->addFilter(new TwigFilter('sw_encode_url', static fn (string $url): string => $url));
    }

    private function media(): MediaEntity
    {
        $thumbnail = new MediaThumbnailEntity();
        $thumbnail->setId('thumbnail');
        $thumbnail->setWidth(800);
        $thumbnail->setUrl('/thumbnail.jpg');

        $media = new MediaEntity();
        $media->setUrl('/original.jpg');
        $media->setTranslated(['alt' => null, 'title' => null]);
        $media->setMetaData(['width' => 2060, 'height' => 763]);
        $media->setThumbnails(new MediaThumbnailCollection([$thumbnail]));

        return $media;
    }

    /**
     * @param list<CategoriesOverviewItem> $categories
     */
    private function overview(array $categories, string $slotId = 'slot'): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Cms:CategoriesOverview id="overview" :categories="categories" itemWidth="144px" :slotId="slotId" skipTarget="block" />',
            ['categories' => $categories, 'slotId' => $slotId],
            ['ViewsTheme:Skip:Target' => ['Skip', 'Target']],
            classComponents: [
                'ViewsTheme:Cms:CategoriesOverview' => [
                    'class' => CategoriesOverview::class,
                    'factory' => static fn () => new CategoriesOverview(),
                    'template' => ['Cms', 'CategoriesOverview'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }
}
