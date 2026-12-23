<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use Composer\InstalledVersions;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailCollection;
use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Adapter\Twig\Extension\NodeExtension;
use Shopware\Core\Framework\Adapter\Twig\Extension\SwSanitizeTwigFilter;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinder;
use Shopware\Core\Framework\Adapter\Twig\TemplateScopeDetector;
use Shopware\Core\Framework\Util\HtmlSanitizer;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Framework\Twig\TokenParser\ThumbnailTokenParser;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Captcha;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Struct\NewsletterStruct;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class NewsletterRenderTest extends ComponentRenderTestCase
{
    private bool $privacyCheckbox = true;

    public function testUnconfiguredBlockRendersOnlyTheSharedSubscriptionForm(): void
    {
        $html = $this->newsletter();

        self::assertStringContainsString('data-cms-element-id="slot"', $html);
        self::assertStringContainsString('g-col-md-12', $html);
        $this->assertClasses($html, 'vi-cms-newsletter', 'position-relative', 'rounded-4', 'overflow-hidden');
        $this->assertClasses($html, 'vi-cms-newsletter__content', 'grid-columns-1');
        $this->assertClasses($html, 'vi-cms-newsletter__form--standalone', 'w-100', 'mx-auto');
        $this->assertClasses($html, 'vi-cms-newsletter__form', 'vi-newsletter-form', 'bg-body', 'text-body', 'rounded-3', 'shadow-sm');
        $this->assertClasses($html, 'vi-newsletter-form__submit', 'btn-primary');
        $this->assertClasses($html, 'vi-newsletter-form-messages', 'd-contents');
        self::assertStringNotContainsString('grid-columns-lg-2', $html);
        self::assertStringNotContainsString('vi-cms-newsletter__intro', $html);
        self::assertStringNotContainsString('vi-cms-newsletter__media', $html);
        self::assertStringNotContainsString('<style>', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Newsletter:Form"', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Form:Handler"', $html);
        self::assertStringContainsString('action="/frontend.form.newsletter.register.handle"', $html);
        self::assertStringContainsString('name="option" value="subscribe"', $html);
        self::assertStringContainsString('type="email"', $html);
        self::assertStringContainsString('contact.privacyNoticeTextModal', $html);
        self::assertMatchesRegularExpression('/<input[^>]*name="acceptedDataProtection"[^>]* required/', $html);
    }

    public function testCopyUsesEscapedTitleAndSanitizedHtmlBesideTheForm(): void
    {
        $this->privacyCheckbox = false;
        $html = $this->newsletter([
            'title' => '<b>Updates</b>',
            'text' => '<p class="text-muted">Join <strong>today</strong></p><img src="bad">',
            'media' => 'deleted',
        ]);

        self::assertStringContainsString('&lt;b&gt;Updates&lt;/b&gt;', $html);
        $this->assertClasses($html, 'vi-cms-newsletter__title', 'fs-3', 'fs-lg-2', 'fw-semibold', 'lh-sm');
        self::assertStringContainsString('<p>Join <strong>today</strong></p>', $html);
        self::assertStringNotContainsString('<img', $html);
        $this->assertClasses($html, 'vi-cms-newsletter__content', 'grid-columns-1', 'grid-columns-lg-2', 'align-items-center');
        self::assertStringNotContainsString('vi-cms-newsletter__form--standalone', $html);
        self::assertStringContainsString('contact.privacyNoticeInformation', $html);
        self::assertStringNotContainsString('name="acceptedDataProtection"', $html);
    }

    public function testEmptyEditorMarkupLeavesNoIntro(): void
    {
        $html = $this->newsletter(['title' => ' ', 'text' => '<p>&nbsp;<br></p>']);

        self::assertStringNotContainsString('vi-cms-newsletter__intro', $html);
        self::assertStringNotContainsString('grid-columns-lg-2', $html);
        self::assertStringContainsString('vi-cms-newsletter__form--standalone', $html);
    }

    public function testImageWithoutCopyKeepsTheFormCenteredAcrossTheCard(): void
    {
        $html = $this->newsletter(media: $this->image());

        self::assertStringNotContainsString('vi-cms-newsletter__intro', $html);
        self::assertStringNotContainsString('grid-columns-lg-2', $html);
        $this->assertClasses($html, 'vi-cms-newsletter__media', 'position-absolute', 'z-0');
        $this->assertClasses($html, 'vi-cms-newsletter__form--standalone', 'w-100', 'mx-auto');
    }

    public function testDecorativeBackgroundSpansBothColumnsAndTakesPrecedenceOverColor(): void
    {
        $html = $this->newsletter(['text' => '<p>Updates</p>', 'backgroundColor' => '#abc'], $this->image());

        self::assertStringNotContainsString('<style>', $html);
        self::assertStringNotContainsString('vi-cms-newsletter__title', $html);
        $this->assertClasses($html, 'vi-cms-newsletter__media', 'position-absolute', 'z-0', 'pe-none');
        $this->assertClasses($html, 'vi-cms-newsletter__image', 'w-100', 'h-100', 'object-fit-cover');
        self::assertMatchesRegularExpression('/vi-cms-newsletter__media[^>]*aria-hidden="true">\s*<img/', $html);
        self::assertStringContainsString('alt="" loading="lazy"', $html);
        self::assertStringNotContainsString('title="Spring"', $html);
        self::assertStringContainsString('srcset="/thumbnail.jpg 800w"', $html);
        self::assertStringContainsString('sizes="100vw"', $html);
        $this->assertClasses($html, 'vi-cms-newsletter__content', 'z-1', 'grid-columns-1', 'grid-columns-lg-2');
        $this->assertClasses($html, 'vi-cms-newsletter__intro', 'text-white');
        $this->assertClasses($html, 'vi-cms-newsletter__form', 'bg-body', 'text-body');
        self::assertMatchesRegularExpression('/<p>Updates<\/p>.*<form\b/s', $html);
    }

    public function testColorsAreScopedToTheSlotWhenMediaIsUnavailable(): void
    {
        foreach (['#DEF' => '#000', '#102030' => '#fff'] as $background => $text) {
            $html = $this->newsletter(['title' => 'Updates', 'media' => 'deleted', 'backgroundColor' => $background]);

            $this->assertClasses($html, 'vi-cms-newsletter__content', 'grid-columns-lg-2');
            self::assertStringContainsString('[data-cms-element-id="slot"] .vi-cms-newsletter {', $html);
            self::assertStringContainsString("--vi-cms-newsletter-bg: $background;", $html);
            self::assertStringContainsString("--vi-cms-newsletter-text-color: $text;", $html);
            self::assertStringNotContainsString(' style=', $html);
        }
    }

    public function testInvalidColorsOrSlotIdsNeverEmitStyles(): void
    {
        self::assertStringNotContainsString('<style>', $this->newsletter(['backgroundColor' => '#abc; color:red']));
        self::assertStringNotContainsString('<style>', $this->newsletter(['backgroundColor' => '#abc'], slotId: 'bad slot'));
    }

    public function testFooterAndCmsHaveSeparateControlsAndCaptchas(): void
    {
        $html = $this->newsletter(withFooter: true);

        self::assertSame(2, preg_match_all('/<form\b[^>]* id="(vi-newsletter-\d+)"/', $html, $matches));
        self::assertNotSame($matches[1][0], $matches[1][1]);
        foreach ($matches[1] as $id) {
            self::assertStringContainsString('id="' . $id . '-email"', $html);
            self::assertStringContainsString('id="' . $id . '-privacy"', $html);
        }
        self::assertSame(2, preg_match_all('/id="(form-[^"]+-basic-captcha-input)"/', $html, $captchaMatches));
        self::assertNotSame($captchaMatches[1][0], $captchaMatches[1][1]);
    }

    protected function configValue(string $key): mixed
    {
        return $key === 'core.loginRegistration.requireDataProtectionCheckbox' && $this->privacyCheckbox;
    }

    protected function sanitizeFilter(): TwigFilter
    {
        $extension = new SwSanitizeTwigFilter(new HtmlSanitizer(cacheEnabled: false));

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

    private function image(): MediaEntity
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

    private function assertClasses(string $html, string $selector, string ...$expected): void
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

    /** @param array<string, string|null> $fields */
    private function newsletter(
        array $fields = [],
        ?MediaEntity $media = null,
        bool $withFooter = false,
        string $slotId = 'slot',
    ): string {
        $data = new NewsletterStruct($fields['backgroundColor'] ?? null);
        $data->setMedia($media);
        $slot = new CmsSlotEntity();
        $slot->setId($slotId);
        $slot->setType('views-newsletter');
        $slot->setSlot('content');
        $slot->setTranslated(['config' => array_map(static fn ($value) => ['source' => 'static', 'value' => $value], $fields)]);
        $slot->setData($data);

        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturn(['basicCaptcha' => ['isActive' => true]]);
        $components = [];
        foreach ([
            'Cms:Element', 'Cms:Newsletter', 'Grid', 'Page:Footer:Newsletter',
            'Newsletter:Form', 'Newsletter:Form:Messages', 'Newsletter:Form:Messages:Sample',
            'Alert', 'Button', 'Form:Handler', 'Form:Input:Group', 'Form:Input', 'Captcha:Basic', 'Privacy:Note',
        ] as $name) {
            $components['ViewsTheme:' . $name] = explode(':', $name);
        }

        return $this->renderComponent(
            "{% include '@Storefront/storefront/block/cms-block-views-newsletter.html.twig' %}"
                . ($withFooter ? '<twig:ViewsTheme:Page:Footer:Newsletter />' : ''),
            ['block' => ['slots' => new CmsSlotCollection([$slot]), 'sectionPosition' => 'main']],
            $components,
            classComponents: ['ViewsTheme:Captcha' => [
                'class' => Captcha::class,
                'factory' => static fn () => new Captcha($config, new SalesChannelContextAccessor(new RequestStack())),
                'template' => ['Captcha'],
                'post_mount' => ['postMount'],
            ]],
        );
    }
}
