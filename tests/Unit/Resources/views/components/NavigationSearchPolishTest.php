<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaType\ImageType;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Webflare\ViewsTheme\Resources\views\components\Product\Cover;
use Webflare\ViewsTheme\Service\ProductDetailUrlBuilder;
use Webflare\ViewsTheme\Resources\views\components\Currency\Action as CurrencyAction;
use Webflare\ViewsTheme\Resources\views\components\Language\Action as LanguageAction;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TokenParser\IncludeTokenParser;
use Twig\TwigFunction;

final class NavigationSearchPolishTest extends ComponentRenderTestCase
{
    private ?object $app = null;

    private ?object $salesChannelContext = null;

    private ?string $activeRoute = null;

    private ?object $page = null;

    public function testHomeLinkFollowsTheSalesChannelEntryPoint(): void
    {
        $html = $this->renderBar($this->salesChannel(homeEnabled: true, homeName: 'Start', navigationCategoryId: 'root-id'));

        self::assertStringContainsString('href="/seo/frontend.home.page"', $html);
        self::assertStringContainsString('data-navigation-id="root-id"', $html);
        self::assertStringContainsString('"homeId":"root-id"', html_entity_decode($html));
        self::assertStringContainsString('>Start<', $html);
        self::assertStringContainsString('title="Start"', $html);
    }

    public function testHomeLinkUsesTheSnippetWhenTheSalesChannelHasNoHomeName(): void
    {
        $html = $this->renderBar($this->salesChannel(homeEnabled: true, homeName: null, navigationCategoryId: 'root-id'));

        self::assertStringContainsString('>general.homeLink<', $html);
        self::assertStringContainsString('title="general.homeLink"', $html);
    }

    public function testHomeLinkIsOmittedWhenTheSalesChannelDisablesIt(): void
    {
        $html = $this->renderBar($this->salesChannel(homeEnabled: false, homeName: 'Start', navigationCategoryId: 'root-id'));

        self::assertStringNotContainsString('frontend.home.page', $html);
        self::assertStringNotContainsString('>Start<', $html);
        self::assertStringNotContainsString('general.homeLink', $html);
    }

    public function testBarControlsCarryTheirCategoryIdAndSkipEmptyFolders(): void
    {
        $html = $this->renderBar(null, [
            $this->item($this->category('parent', 'Women', children: 1), [
                $this->item($this->category('child', 'Dresses')),
            ]),
            $this->item($this->category('leaf', 'Sale')),
            $this->item($this->category('empty-folder', 'Lookbook', 'folder')),
        ]);

        self::assertStringContainsString('data-navigation-id="parent"', $html);
        self::assertStringContainsString('data-navigation-id="leaf"', $html);
        self::assertStringNotContainsString('Lookbook', $html);
        self::assertSame(2, preg_match_all('/data-navigation-id="parent"/', $html));
    }

    public function testFlyoutControlsCarryTheirCategoryId(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Navigation:Flyout :navigation="navigation" />',
            [
                'navigation' => (object) [
                    'active' => $this->category('root', 'Root'),
                    'tree' => [
                        $this->item($this->category('parent', 'Women'), [
                            $this->item($this->category('child', 'Dresses')),
                            $this->item($this->category('folder', 'Guide', 'folder'), [
                                $this->item($this->category('guide-child', 'Size')),
                            ]),
                        ]),
                        $this->item($this->category('empty-folder', 'Empty', 'folder')),
                    ],
                ],
            ],
            [
                'ViewsTheme:Navigation:Flyout' => ['Navigation', 'Flyout'],
                'ViewsTheme:Navigation:Flyout:Column' => ['Navigation', 'Flyout', 'Column'],
                'ViewsTheme:Navigation:Flyout:Item' => ['Navigation', 'Flyout', 'Item'],
                'ViewsTheme:Navigation:Flyout:Teaser' => ['Navigation', 'Flyout', 'Teaser'],
            ],
        );

        self::assertStringContainsString('data-navigation-id="parent"', $html);
        self::assertStringContainsString('data-navigation-id="child"', $html);
        self::assertStringContainsString('data-navigation-id="folder"', $html);
        self::assertStringContainsString('data-navigation-id="guide-child"', $html);
        self::assertStringNotContainsString('Empty', $html);
    }

    public function testDrawerFolderWithChildrenHasNoHashHrefAndStillDrills(): void
    {
        $html = $this->renderDrawerItem($this->category('folder', 'Guide', 'folder', 2));

        self::assertStringNotContainsString('href="#"', $html);
        self::assertStringNotContainsString('aria-current', $html);
        self::assertStringContainsString('>Guide<', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Navigation:Drawer:Drill"', $html);
        self::assertStringContainsString('navigationId=folder', $html);
    }

    public function testDrawerFolderWithoutChildrenIsText(): void
    {
        $html = $this->renderDrawerItem($this->category('folder', 'Lookbook', 'folder'));

        self::assertStringNotContainsString('href="#"', $html);
        self::assertStringNotContainsString('aria-current', $html);
        self::assertStringNotContainsString('<a', $html);
        self::assertStringNotContainsString('ViewsTheme:Navigation:Drawer:Drill', $html);
        self::assertStringContainsString('>Lookbook<', $html);
    }

    public function testDrawerPageCategoryKeepsItsLinkAndActiveState(): void
    {
        $html = $this->renderDrawerItem($this->category('cat-1', 'Women'), 'cat-1');

        self::assertStringContainsString('href="/navigation/cat-1"', $html);
        self::assertStringContainsString('aria-current="page"', $html);
        self::assertStringNotContainsString('href="#"', $html);
    }

    public function testDrawerLanguageAndCurrencyFormsKeepTheDynamicRedirect(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Navigation:Drawer:Footer :languages="languages" :currencies="currencies" />',
            [
                'languages' => [
                    $this->named('lang-de', 'Deutsch'),
                    $this->named('lang-en', 'English'),
                ],
                'currencies' => [
                    $this->named('cur-eur', 'Euro', '€'),
                    $this->named('cur-usd', 'US Dollar', '$'),
                ],
            ],
            [
                'ViewsTheme:Navigation:Drawer:Footer' => ['Navigation', 'Drawer', 'Footer'],
                'ViewsTheme:Dropdown' => ['Dropdown'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Language:Menu' => ['Language', 'Menu'],
                'ViewsTheme:Language:Flag' => ['Language', 'Flag'],
                'ViewsTheme:Currency:Menu' => ['Currency', 'Menu'],
            ],
            [],
            [
                'ViewsTheme:Language:Action' => [
                    'class' => LanguageAction::class,
                    'factory' => fn (): LanguageAction => new LanguageAction(new SalesChannelContextAccessor(new RequestStack())),
                    'template' => ['Language', 'Action'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Currency:Action' => [
                    'class' => CurrencyAction::class,
                    'factory' => fn (): CurrencyAction => new CurrencyAction(new SalesChannelContextAccessor(new RequestStack())),
                    'template' => ['Currency', 'Action'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        self::assertSame(2, substr_count($html, 'data-form-add-dynamic-redirect="true"'));
        self::assertStringContainsString('action="/frontend.checkout.switch-language"', $html);
        self::assertStringContainsString('action="/frontend.checkout.configure"', $html);
    }

    public function testSearchBarRestoresThePageTermOnlyOnTheSearchPage(): void
    {
        $onSearch = $this->renderSearchBar('frontend.search.page', 'shoes');
        $elsewhere = $this->renderSearchBar('frontend.navigation.page', 'shoes');

        self::assertStringContainsString('value="shoes"', $onSearch);
        self::assertStringNotContainsString('value="shoes"', $elsewhere);
        self::assertMatchesRegularExpression('/<input\b[^>]*\bvalue=""/', $elsewhere);
    }

    public function testSearchBarUsesTheRequestQueryWhenThePageTermIsEmpty(): void
    {
        $this->app = new class {
            public object $request;

            public function __construct()
            {
                $this->request = new class {
                    public object $query;

                    public function __construct()
                    {
                        $this->query = new class {
                            public function get(string $key): ?string
                            {
                                return $key === 'search' ? 'boots' : null;
                            }
                        };
                    }
                };
            }
        };

        $html = $this->renderSearchBar('frontend.search.page', null);

        self::assertStringContainsString('value="boots"', $html);
    }

    public function testSearchActionPublishesTheSearchPagePath(): void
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

        self::assertStringContainsString('searchPagePath', $html);
        self::assertStringContainsString('frontend.search.page', $html);
    }

    public function testSearchSuggestionAlignsItsContentsAtTheTop(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Search:Suggest:Item :product="product" />',
            ['product' => ['id' => 'p', 'translated' => ['name' => 'Product']]],
            [
                'ViewsTheme:Search:Suggest:Item' => ['Search', 'Suggest', 'Item'],
                'ViewsTheme:Product:Cover' => 'stub',
                'ViewsTheme:Product:Name' => 'stub',
                'ViewsTheme:Product:Price' => 'stub',
            ],
            ['stub' => '<span></span>'],
        );

        self::assertStringContainsString('align-items-start', $html);
        self::assertStringNotContainsString('align-items-center', $html);
    }

    public function testCoverPassesOnlyCompleteDimensionsToLazyThumbnails(): void
    {
        $media = new MediaEntity();
        $media->setUrl('/image.jpg');
        $media->setMediaType(new ImageType());
        $media->setMetaData(['width' => 600, 'height' => 400]);

        self::assertStringContainsString('lazy 600x400', $this->renderCover($media));

        foreach ([['width' => 600], ['width' => 0, 'height' => 400], ['width' => 'bad', 'height' => 400]] as $metadata) {
            $media->setMetaData($metadata);
            self::assertStringContainsString('lazy -x-', $this->renderCover($media));
        }
    }

    private function renderCover(MediaEntity $media): string
    {
        $builder = new ProductDetailUrlBuilder($this->createStub(SeoUrlPlaceholderHandlerInterface::class), new RequestStack());

        return $this->renderComponent(
            '<twig:ViewsTheme:Product:Cover :cover="media" />',
            ['media' => $media],
            [],
            ['product-image-thumbnails' => "{{ attributes.loading }} {{ attributes.width|default('-') }}x{{ attributes.height|default('-') }}"],
            [
                'ViewsTheme:Product:Cover' => [
                    'class' => Cover::class,
                    'factory' => static fn () => new Cover($builder),
                    'template' => ['Product', 'Cover'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('seoUrl', static fn (string $route): string => '/seo/' . $route));
        $twig->addFunction(new TwigFunction('path', static function (string $route, array $params = []): string {
            $query = $params === [] ? '' : '?' . http_build_query($params);

            return '/' . $route . $query;
        }));
        $twig->addFunction(new TwigFunction('category_url', static fn (object $category): string => '/navigation/' . $category->id));
        $twig->addFunction(new TwigFunction('category_linknewtab', static fn (): bool => false));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/' . $path));
        $twig->addTokenParser(new class extends IncludeTokenParser {
            public function getTag(): string
            {
                return 'sw_thumbnails';
            }
        });

        if ($this->app !== null) {
            $twig->addGlobal('app', $this->app);
        }
        if ($this->salesChannelContext !== null) {
            $twig->addGlobal('context', $this->salesChannelContext);
        }
        if ($this->activeRoute !== null) {
            $twig->addGlobal('activeRoute', $this->activeRoute);
        }
        if ($this->page !== null) {
            $twig->addGlobal('page', $this->page);
        }
    }

    private function renderSearchBar(string $route, ?string $term): string
    {
        $this->activeRoute = $route;
        $this->page = $term === null ? null : (object) ['searchTerm' => $term];

        return $this->renderComponent(
            '<twig:ViewsTheme:Search:Bar />',
            [],
            ['ViewsTheme:Search:Bar' => ['Search', 'Bar']],
        );
    }

    /**
     * @param list<object> $tree
     */
    private function renderBar(?object $salesChannel, array $tree = []): string
    {
        $this->salesChannelContext = $salesChannel === null ? null : (object) ['salesChannel' => $salesChannel];

        return $this->renderComponent(
            '<twig:ViewsTheme:Navigation:Bar :navigation="navigation" :navigationDepth="2" />',
            ['navigation' => (object) ['tree' => $tree]],
            [
                'ViewsTheme:Navigation:Bar' => ['Navigation', 'Bar'],
                'ViewsTheme:Navigation:Bar:Item' => ['Navigation', 'Bar', 'Item'],
            ],
        );
    }

    private function renderDrawerItem(object $category, ?string $activeId = null): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Navigation:Drawer:Item :item="item" :activeId="activeId" />',
            [
                'item' => $this->item($category),
                'activeId' => $activeId,
            ],
            [
                'ViewsTheme:Navigation:Drawer:Item' => ['Navigation', 'Drawer', 'Item'],
                'ViewsTheme:Navigation:Drawer:Drill' => ['Navigation', 'Drawer', 'Drill'],
            ],
        );
    }

    private function salesChannel(bool $homeEnabled, ?string $homeName, string $navigationCategoryId): object
    {
        return (object) [
            'navigationCategoryId' => $navigationCategoryId,
            'translated' => (object) [
                'homeEnabled' => $homeEnabled,
                'homeName' => $homeName,
            ],
        ];
    }

    private function category(string $id, string $name, string $type = 'page', int $children = 0): object
    {
        return (object) [
            'id' => $id,
            'type' => $type,
            'translated' => (object) ['name' => $name],
            'visibleChildCount' => $children,
        ];
    }

    /**
     * @param list<object> $children
     */
    private function item(object $category, array $children = []): object
    {
        return (object) [
            'category' => $category,
            'children' => $children,
        ];
    }

    private function named(string $id, string $name, ?string $symbol = null): object
    {
        $entity = (object) [
            'id' => $id,
            'name' => $name,
            'translated' => (object) ['name' => $name],
        ];
        if ($symbol !== null) {
            $entity->symbol = $symbol;
        }

        return $entity;
    }
}
