<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Webflare\ViewsTheme\Resources\views\components\Product\Listing;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TwigFunction;

final class SkipLinkTargetsTest extends ComponentRenderTestCase
{
    public function testMainNavigationIsTheSkipLinkTarget(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Navigation:Bar :navigation="navigation" :navigationDepth="1" />',
            ['navigation' => (object) ['tree' => []]],
            [
                'ViewsTheme:Navigation:Bar' => ['Navigation', 'Bar'],
            ],
        );

        self::assertMatchesRegularExpression('/<nav\b[^>]*\bid="main-navigation-menu"/', $html);
        self::assertStringContainsString('header.navigationAriaLabel', $html);
    }

    public function testDesktopSearchTriggerIsTheSkipLinkTarget(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Search:Action />',
            [],
            [
                'ViewsTheme:Search:Action' => ['Search', 'Action'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Search:Overlay' => 'stub/overlay.html.twig',
            ],
            ['stub/overlay.html.twig' => ''],
        );

        self::assertMatchesRegularExpression('/<button\b[^>]*\bid="header-main-search-input"/', $html);
        self::assertStringContainsString('header.searchButton', $html);
    }

    public function testProductListingWrapperIsTheSkipLinkTarget(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:Listing />',
            [],
            [
                'ViewsTheme:Product:Listing:Results' => 'stub/results.html.twig',
            ],
            ['stub/results.html.twig' => 'RESULTS'],
            [
                'ViewsTheme:Product:Listing' => [
                    'class' => Listing::class,
                    'factory' => fn (): Listing => new Listing(
                        new RequestStack(),
                        $this->createStub(SystemConfigService::class),
                        new SalesChannelContextAccessor(new RequestStack()),
                    ),
                    'template' => ['Product', 'Listing'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        self::assertMatchesRegularExpression('/<div\b[^>]*\bid="product-listing"/', $html);
        self::assertStringContainsString('RESULTS', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('seoUrl', static fn (string $route): string => '/seo/' . $route));
        $twig->addFunction(new TwigFunction('path', static function (string $route, array $params = []): string {
            $query = $params === [] ? '' : '?' . http_build_query($params);

            return '/' . $route . $query;
        }));
    }
}
