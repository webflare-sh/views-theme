<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\storefront;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\DeliveryTime\DeliveryTimeEntity;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\Node\EmptyNode;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;
use Twig\TokenStream;
use Twig\TwigFunction;
use Twig\TwigTest;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class SeoMetaTest extends ComponentRenderTestCase
{
    public function testPageLogoFillsSocialImagesWhenDesktopLogoIsEmpty(): void
    {
        $html = $this->renderMeta([
            'sw-logo-desktop' => null,
            'page-logo' => 'https://shop.example/page-logo.png',
        ]);

        self::assertSame('https://shop.example/page-logo.png', $this->metaContent($html, 'property', 'og:image'));
        self::assertSame('https://shop.example/page-logo.png', $this->metaContent($html, 'name', 'twitter:image'));
    }

    public function testDesktopLogoWinsOverPageLogo(): void
    {
        $html = $this->renderMeta([
            'sw-logo-desktop' => 'https://shop.example/desktop.png',
            'page-logo' => 'https://shop.example/page-logo.png',
        ]);

        self::assertSame('https://shop.example/desktop.png', $this->metaContent($html, 'property', 'og:image'));
        self::assertSame('https://shop.example/desktop.png', $this->metaContent($html, 'name', 'twitter:image'));
    }

    public function testEmptySocialImagesWhenNeitherLogoIsSet(): void
    {
        $html = $this->renderMeta([
            'sw-logo-desktop' => '',
            'page-logo' => null,
        ]);

        self::assertSame('', $this->metaContent($html, 'property', 'og:image'));
        self::assertSame('', $this->metaContent($html, 'name', 'twitter:image'));
    }

    public function testCarouselBreakpoints(): void
    {
        $theme = json_decode(file_get_contents($this->viewsDir() . '/../theme.json'), true, flags: JSON_THROW_ON_ERROR);
        $fields = $theme['config']['fields'];
        self::assertSame(0, $fields['sw-breakpoint-xs']['value']);
        $points = ['sm' => 520, 'md' => 768, 'lg' => 1024, 'xl' => 1260, 'xxl' => 1600];
        $config = [];
        foreach ($points as $point => $width) {
            self::assertSame($width, $fields['sw-breakpoint-' . $point]['value']);
            $config['breakpoint.' . $point] = (string) ($width + 10);
        }

        foreach ([0 => [], 10 => $config] as $offset => $values) {
            $html = $this->renderMeta($values);
            foreach ($points as $point => $width) {
                $rule = '@media (min-width: ' . ($width + $offset) . 'px) { [data-vi-carousel-slides-' . $point . '] { --vi-carousel-slides: var(--vi-carousel-slides-' . $point . '); }';
                self::assertStringContainsString($rule, preg_replace('/\s+/', ' ', $html));
            }
            self::assertStringContainsString('--vi-carousel-gap: var(--spacing-4)', $html);
        }
    }

    public function testTrackingBlockReplacesCoreAnalytics(): void
    {
        $source = (string) file_get_contents($this->viewsDir() . '/storefront/layout/meta.html.twig');
        self::assertSame(1, preg_match('/{% block layout_head_javascript_tracking %}(.*?){% endblock %}/s', $source, $matches));
        self::assertStringContainsString('<twig:ViewsTheme:Analytics', $matches[1]);
        self::assertStringContainsString('storefrontAnalytics.isActive()', $matches[1]);
        self::assertStringContainsString('storefrontAnalytics.getTrackingId()|trim', $matches[1]);
        self::assertStringNotContainsString('parent()', $matches[1]);
        self::assertStringNotContainsString('gtagActive', $source);
    }

    public function testLayoutMetaDoesNotReplaceTheProductOpenGraphBlock(): void
    {
        $source = (string) file_get_contents($this->viewsDir() . '/storefront/layout/meta.html.twig');
        $productMeta = $this->viewsDir() . '/storefront/page/product-detail/meta.html.twig';

        self::assertStringNotContainsString('layout_head_meta_tags_opengraph', $source);
        self::assertFileDoesNotExist($productMeta);
    }

    public function testProductPageDropsIncompleteProductMicrodata(): void
    {
        $html = $this->renderStorefront(
            '@ViewsTheme/storefront/page/content/product-detail.html.twig',
            <<<'TWIG'
                {% block base_main_inner %}
                    {% block cms_content %}
                        <div class="cms-page" itemscope itemtype="https://schema.org/Product">parent</div>
                    {% endblock %}
                {% endblock %}
                TWIG,
            [
                'page' => [
                    'cmsPage' => [
                        'cssClass' => 'is-ctl-product',
                    ],
                ],
            ],
            [
                'sw_block' => static fn (string $name): string => 'block:' . $name,
            ],
        );

        self::assertStringContainsString('class="cms-page is-ctl-product"', $html);
        self::assertStringContainsString('block:page_content_blocks', $html);
        self::assertStringNotContainsString('itemscope', $html);
        self::assertStringNotContainsString('itemtype', $html);
        self::assertStringNotContainsString('schema.org/Product', $html);
    }

    public function testProductDescriptionHasNoItemprop(): void
    {
        $product = new SalesChannelProductEntity();
        $product->setId('product');
        $product->setTranslated(['description' => '<p>A long description</p>']);

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:Description :product="product" />',
            ['product' => $product],
            ['ViewsTheme:Product:Description' => ['Product', 'Description']],
        );

        self::assertStringContainsString('<p>A long description</p>', $html);
        self::assertStringNotContainsString('itemprop', $html);
    }

    public function testDeliveryInformationHasNoAvailabilityMicrodata(): void
    {
        $deliveryTime = new DeliveryTimeEntity();
        $deliveryTime->setId('delivery-time');
        $deliveryTime->setTranslated(['name' => '1-3 days']);

        $product = new SalesChannelProductEntity();
        $product->setId('product');
        $product->setActive(true);
        $product->setStock(10);
        $product->setMinPurchase(1);
        $product->setIsCloseout(false);
        $product->setDeliveryTime($deliveryTime);

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:DeliveryInformation :product="product" />',
            ['product' => $product],
            ['ViewsTheme:Product:DeliveryInformation' => ['Product', 'DeliveryInformation']],
        );

        self::assertStringContainsString('detail.deliveryTimeAvailable', $html);
        self::assertStringNotContainsString('itemprop', $html);
        self::assertStringNotContainsString('schema.org', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFilter(new TwigFilter('format_date', static fn (mixed $date, string $format = 'medium', ?string $locale = null): string => 'FORMATTED'));
    }

    /**
     * @param array<string, string|null> $logos
     */
    private function renderMeta(array $logos): string
    {
        return $this->renderStorefront(
            '@ViewsTheme/storefront/layout/meta.html.twig',
            <<<'TWIG'
                {% block layout_head_inner %}
                    <meta property="og:image" content="{% block layout_head_meta_tags_image_og %}{% endblock %}">
                    <meta name="twitter:image" content="{% block layout_head_meta_tags_image_twitter %}{% endblock %}">
                {% endblock %}
                {% block layout_head_theme_css_vars %}{% endblock %}
                TWIG,
            [],
            [
                'theme_config' => static fn (string $key) => $logos[$key] ?? null,
                'views_theme_css_vars' => static fn (): array => [],
                'asset' => static fn (string $path): string => $path,
            ],
        );
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, callable> $functions
     */
    private function renderStorefront(string $template, string $parent, array $context, array $functions): string
    {
        $filesystem = new FilesystemLoader();
        $filesystem->addPath($this->viewsDir(), 'ViewsTheme');

        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['parent.html.twig' => $parent]),
            $filesystem,
        ]));
        $twig->addTokenParser(new class extends AbstractTokenParser {
            public function parse(Token $token): EmptyNode
            {
                $stream = $this->parser->getStream();
                $this->expectTemplateName($stream);
                $stream->expect(Token::BLOCK_END_TYPE);

                $line = $token->getLine();
                $stream->injectTokens([
                    new Token(Token::BLOCK_START_TYPE, '', $line),
                    new Token(Token::NAME_TYPE, 'extends', $line),
                    new Token(Token::STRING_TYPE, 'parent.html.twig', $line),
                    new Token(Token::BLOCK_END_TYPE, '', $line),
                ]);

                return new EmptyNode($line);
            }

            public function getTag(): string
            {
                return 'sw_extends';
            }

            private function expectTemplateName(TokenStream $stream): void
            {
                $stream->expect(Token::STRING_TYPE);
            }
        });
        $twig->addTest(new TwigTest('same as', static fn (mixed $left, mixed $right): bool => $left === $right));

        foreach ($functions as $name => $callable) {
            $twig->addFunction(new TwigFunction($name, $callable));
        }

        return $twig->render($template, $context);
    }

    private function metaContent(string $html, string $attribute, string $name): string
    {
        $pattern = '/<meta ' . $attribute . '="' . preg_quote($name, '/') . '" content="([^"]*)">/';
        self::assertSame(1, preg_match($pattern, $html, $matches), $html);

        return $matches[1];
    }

    private function viewsDir(): string
    {
        return dirname(__DIR__, 5) . '/src/Resources/views';
    }
}
