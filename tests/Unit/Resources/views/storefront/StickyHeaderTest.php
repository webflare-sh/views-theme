<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\storefront;

use PHPUnit\Framework\Attributes\DataProvider;
use Shopware\Core\Framework\Adapter\Twig\Extension\TwigFeaturesWithInheritanceExtension;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinderInterface;
use Shopware\Core\Framework\Adapter\Twig\TemplateScopeDetector;
use Shopware\Core\Framework\Adapter\Twig\TokenParser\ExtendsTokenParser;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class StickyHeaderTest extends ComponentRenderTestCase
{
    private const RESOURCES = __DIR__ . '/../../../../../src/Resources/';
    private const HEADER_MOUNT = 'data-component="ViewsTheme:Page:Header:Main"';

    private ?bool $sticky = null;
    private bool $wishlist = false;

    public function testStickyHeaderSettingIsBooleanAndDefaultsToOff(): void
    {
        $config = new \SimpleXMLElement((string) file_get_contents(self::RESOURCES . 'config/config.xml'));
        $fields = $config->xpath('/config/card/input-field[name="stickyHeader"]');

        self::assertCount(1, $fields);
        $field = $fields[0];
        self::assertSame('bool', (string) $field['type']);
        self::assertSame('false', (string) $field->defaultValue);
    }

    /** @return iterable<string, array{?bool, bool, string}> */
    public static function headerSettings(): iterable
    {
        yield 'unset' => [null, false, 'header-main'];
        yield 'disabled with wishlist' => [false, true, 'header-main'];
        yield 'enabled without wishlist' => [true, false, 'header-main sticky-top bg-body'];
        yield 'enabled with wishlist' => [true, true, 'header-main sticky-top bg-body'];
    }

    #[DataProvider('headerSettings')]
    public function testStandardHeader(?bool $sticky, bool $wishlist, string $classes): void
    {
        $this->sticky = $sticky;
        $this->wishlist = $wishlist;
        $html = $this->renderHeader();

        self::assertSame(1, substr_count($html, '<header '));
        self::assertMatchesRegularExpression('/^staging\s*<header class="' . $classes . '">\s*<div class="container">/', trim($html));
        self::assertSame((int) $sticky, substr_count($html, self::HEADER_MOUNT));
        self::assertSame((int) $wishlist, substr_count($html, 'wishlist-owner'));
        self::assertSame((int) $wishlist, substr_count($html, 'wishlist-action'));
        if ($wishlist) {
            self::assertMatchesRegularExpression('/wishlist-action.*wishlist-owner.*<\/header>/s', $html);
        }
    }

    public function testLoggedInWishlistRendersOnlyTheStateManager(): void
    {
        $html = $this->renderComponent('<twig:ViewsTheme:Wishlist :loggedIn="true" />', [], [
            'ViewsTheme:Wishlist' => ['Wishlist'],
        ]);

        self::assertMatchesRegularExpression('/^<div\s+[^>]*data-component="ViewsTheme:Wishlist"[^>]*>\s*<\/div>$/', trim($html));
        self::assertStringContainsString('frontend.wishlist.product.merge', $html);
    }

    public function testHeaderDoesNotRepeatTheBaseLayoutStagingBanner(): void
    {
        $html = $this->renderHeader('{% block base_staging_info %}staging{% endblock %}');

        self::assertStringNotContainsString('staging', $html);
    }

    public function testMinimalHeaderStaysNonStickyAndKeepsItsOwnWishlist(): void
    {
        $this->sticky = true;
        foreach ([false, true] as $enabled) {
            $this->wishlist = $enabled;
            $html = $this->renderComponent('<twig:ViewsTheme:Page:Header:Minimal />', [], [
                'ViewsTheme:Page:Header:Minimal' => ['Page', 'Header', 'Minimal'],
                'ViewsTheme:Page:Logo' => 'empty',
                'ViewsTheme:Page:Support' => 'empty',
                'ViewsTheme:Button' => 'empty',
                'ViewsTheme:Wishlist' => 'owner',
            ], ['empty' => '', 'owner' => 'wishlist-owner']);

            self::assertStringContainsString('<header', $html);
            self::assertStringNotContainsString('sticky-top', $html);
            self::assertStringNotContainsString(self::HEADER_MOUNT, $html);
            self::assertSame((int) $enabled, substr_count($html, 'wishlist-owner'));
        }
    }

    public function testCheckoutReplacesTheStandardHeaderAndCartInheritsIt(): void
    {
        $pages = self::RESOURCES . 'views/storefront/page/';
        foreach (['checkout/address', 'checkout/confirm', 'checkout/finish', 'account/order'] as $page) {
            $source = (string) file_get_contents($pages . $page . '/index.html.twig');
            self::assertMatchesRegularExpression('/{% block base_esi_header %}\s*<twig:ViewsTheme:Page:Header:Minimal\b/', $source);
            self::assertStringNotContainsString('sticky-top', $source);
        }

        $cart = (string) file_get_contents($pages . 'checkout/cart/index.html.twig');
        self::assertStringNotContainsString('base_esi_header', $cart);
    }

    protected function configValue(string $key): mixed
    {
        return match ($key) {
            'ViewsTheme.config.stickyHeader' => $this->sticky,
            'core.cart.wishlistEnabled' => $this->wishlist,
            default => null,
        };
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $finder = $this->createStub(TemplateFinderInterface::class);
        $finder->method('find')->willReturnArgument(0);
        $twig->addTokenParser(new ExtendsTokenParser($finder, new TemplateScopeDetector(new RequestStack())));
        $twig->addExtension(new TwigFeaturesWithInheritanceExtension($finder));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
    }

    private function renderHeader(string $base = ''): string
    {
        return $this->renderComponent("{% include '@ViewsTheme/storefront/layout/header.html.twig' %}", [], [
            'ViewsTheme:Page:Header:Main' => ['Page', 'Header', 'Main'],
            'ViewsTheme:Page:Logo' => 'empty',
            'ViewsTheme:Page:Header:Actions' => ['Page', 'Header', 'Actions'],
            'ViewsTheme:Navigation:Drawer:Action' => 'empty',
            'ViewsTheme:Language:Action' => 'empty',
            'ViewsTheme:Currency:Action' => 'empty',
            'ViewsTheme:Search:Action' => 'empty',
            'ViewsTheme:Account:Action' => 'empty',
            'ViewsTheme:Cart:Drawer:Action' => 'empty',
            'ViewsTheme:Cart' => 'empty',
            'ViewsTheme:Wishlist:Action' => 'action',
            'ViewsTheme:Wishlist' => 'owner',
        ], [
            '@Storefront/storefront/base.html.twig' => $base,
            '@Storefront/storefront/layout/header.html.twig' => <<<'TWIG'
                {% block base_header %}
                    {% block base_header_inner %}
                        <div class="container"><twig:ViewsTheme:Page:Header:Main /></div>
                    {% endblock %}
                {% endblock %}
                TWIG,
            '@Storefront/storefront/utilities/staging-info.html.twig' => 'staging',
            'empty' => '',
            'action' => 'wishlist-action',
            'owner' => 'wishlist-owner',
        ]);
    }
}
