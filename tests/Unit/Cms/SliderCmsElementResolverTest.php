<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Cms;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\SalesChannel\CategoryRoute;
use Shopware\Core\Content\Category\SalesChannel\NavigationRoute;
use Shopware\Core\Content\Category\Service\AbstractCategoryUrlGenerator;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\FieldConfig;
use Shopware\Core\Content\Cms\DataResolver\FieldConfigCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\LandingPage\LandingPageCollection;
use Shopware\Core\Content\LandingPage\LandingPageDefinition;
use Shopware\Core\Content\LandingPage\LandingPageEntity;
use Shopware\Core\Content\LandingPage\SalesChannel\LandingPageRoute;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaType\SpatialObjectType;
use Shopware\Core\Content\Media\SalesChannel\MediaRoute;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Content\Product\SalesChannel\ProductCloseoutFilter;
use Shopware\Core\Content\Product\SalesChannel\ProductCloseoutFilterFactory;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Cache\EntityCacheKeyGenerator;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\Bucket\Bucket;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\Bucket\TermsResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Cms\SliderCmsElementResolver;
use Webflare\ViewsTheme\Service\ProductDetailUrlBuilder;
use Webflare\ViewsTheme\Struct\SliderSlide;
use Webflare\ViewsTheme\Struct\SliderStruct;

final class SliderCmsElementResolverTest extends TestCase
{
    private SliderCmsElementResolver $resolver;
    private ResolverContext $context;
    private SalesChannelEntity $channel;
    private SalesChannelRepository $products;
    private SystemConfigService $config;
    private MediaEntity $image;
    /** @var list<string> */
    private array $tags = [];

    protected function setUp(): void
    {
        $this->channel = new SalesChannelEntity();
        $this->channel->setId(Uuid::randomHex());
        $this->channel->setNavigationCategoryId(Uuid::randomHex());
        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannel')->willReturn($this->channel);
        $context->method('getSalesChannelId')->willReturn($this->channel->getId());
        $this->context = new ResolverContext($context, new Request());

        $categories = $this->createStub(AbstractCategoryUrlGenerator::class);
        $categories->method('generate')->willReturnCallback(static fn (CategoryEntity $category) => '/category/' . $category->getId());
        $seo = $this->createStub(SeoUrlPlaceholderHandlerInterface::class);
        $seo->method('generate')->willReturnCallback(static fn (string $route, array $params) => $route . '?' . http_build_query($params));
        $tags = $this->createStub(CacheTagCollector::class);
        $tags->method('addTag')->willReturnCallback(function (string ...$tags): void {
            array_push($this->tags, ...$tags);
        });
        $this->config = $this->createStub(SystemConfigService::class);
        $this->products = $this->createMock(SalesChannelRepository::class);
        $this->resolver = new SliderCmsElementResolver(
            $categories,
            new ProductDetailUrlBuilder($seo, new RequestStack()),
            $seo,
            $tags,
            $this->config,
            new ProductCloseoutFilterFactory(),
            $this->createStub(EntityRepository::class),
            $this->products,
            $this->createStub(EntityRepository::class),
        );
        $this->image = $this->image();
    }

    public function testCollectBatchesOnlyKnownViewportImagesAndSelectedTargets(): void
    {
        self::assertSame('views-slider', $this->resolver->getType());
        $this->config->method('getBool')->willReturn(true);
        $media = ['mobile' => Uuid::randomHex(), 'tablet' => Uuid::randomHex(), 'desktop' => Uuid::randomHex()];
        $category = Uuid::randomHex();
        $product = Uuid::randomHex();
        $page = Uuid::randomHex();
        $slot = $this->slot([
            ['media' => $media + ['other' => Uuid::randomHex()], 'linkType' => 'category', 'categoryId' => $category, 'productId' => Uuid::randomHex()],
            ['media' => ['desktop' => $media['mobile']], 'linkType' => 'product', 'productId' => $product],
            ['linkType' => 'product', 'productId' => $product],
            ['linkType' => 'landing_page', 'landingPageId' => $page],
        ]);
        $suffix = $slot->getUniqueIdentifier();
        $all = $this->resolver->collect($slot, $this->context)->all();
        self::assertSame(array_values($media), $all[MediaDefinition::class]['media_' . $suffix]->getIds());
        self::assertSame([$category], $all[CategoryDefinition::class]['categories_' . $suffix]->getIds());
        $products = $all[ProductDefinition::class]['products_' . $suffix];
        self::assertSame([$product], $products->getIds());
        self::assertEquals([
            new ProductAvailableFilter($this->channel->getId(), ProductVisibilityDefinition::VISIBILITY_LINK),
            new ProductCloseoutFilter(),
        ], $products->getFilters());
        $pages = $all[LandingPageDefinition::class]['landing_pages_' . $suffix];
        self::assertSame([$page], $pages->getIds());
        self::assertEquals([new EqualsFilter('active', true), new EqualsFilter('salesChannels.id', $this->channel->getId())], $pages->getFilters());
    }

    public function testIgnoresMalformedOrMappedItemsAndSetsEmptyStruct(): void
    {
        $mapped = $this->slot([]);
        $mapped->setFieldConfig(new FieldConfigCollection([
            new FieldConfig('items', FieldConfig::SOURCE_MAPPED, [['media' => ['tablet' => $this->image->getId()]]]),
        ]));
        $slots = [
            $mapped,
            $this->slot([]),
            $this->slot(['media' => []]),
            $this->slot([null, 'bad', ['linkType' => [], 'media' => ['desktop' => []]]]),
        ];
        foreach ($slots as $slot) {
            self::assertNull($this->resolver->collect($slot, $this->context));
            $this->resolver->enrich($slot, $this->context, new ElementDataCollection());
            self::assertInstanceOf(SliderStruct::class, $slot->getData());
            self::assertSame('views_theme_cms_slider', $slot->getData()->getApiAlias());
            self::assertSame([], $slot->getData()->getItems());
        }
    }

    public function testTitledSlideWithoutAnyMediaNeedsNoLookup(): void
    {
        $this->products->expects(self::never())->method('search');
        $this->products->expects(self::never())->method('aggregate');
        $slot = $this->slot([['title' => 'Intro', 'backgroundColor' => '#fF0A']]);
        self::assertNull($this->resolver->collect($slot, $this->context));
        $this->resolver->enrich($slot, $this->context, new ElementDataCollection());
        $items = $slot->getData()->getItems();
        self::assertCount(1, $items);
        self::assertSame('Intro', $items[0]->getTitle());
        self::assertSame('#fF0A', $items[0]->getBackgroundColor());
        self::assertSame([null, null, null], array_values($items[0]->getEffectiveMedia()));
        self::assertSame([], $this->tags);
    }

    public function testSlideAlignmentDefaultsToStartAndRejectsUnknownValues(): void
    {
        $this->products->expects(self::never())->method('search');
        $items = $this->enrich([
            [],
            ['alignment' => 'start'],
            ['alignment' => 'center'],
            ['alignment' => 'end'],
            ['alignment' => 'end text-danger'],
            ['alignment' => ['center']],
        ]);
        self::assertSame(
            ['start', 'start', 'center', 'end', 'start', 'start'],
            array_map(static fn (SliderSlide $slide) => $slide->getAlignment(), $items),
        );
    }

    public function testFiltersBeforeImageInheritanceAndPreservesOrder(): void
    {
        $id = Uuid::randomHex();
        $first = $this->image;
        $second = $this->image();
        $private = $this->image();
        $private->setPrivate(true);
        $empty = $this->image();
        $empty->setUrl(' ');
        $spatial = $this->image();
        $spatial->setMediaType(new SpatialObjectType());
        $document = $this->image();
        $document->setMimeType('application/pdf');

        $items = $this->enrich([
            ['title' => ' ', 'media' => ['mobile' => $first->getId()]],
            ['title' => 'Missing', 'backgroundColor' => [], 'media' => ['mobile' => Uuid::randomHex()]],
            ['title' => 'Invalid', 'backgroundColor' => '#123456', 'media' => ['mobile' => $empty->getId(), 'tablet' => $spatial->getId(), 'desktop' => $document->getId()]],
            ['title' => ' Desktop ', 'id' => $id, 'headingTag' => 'script', 'backgroundColor' => '#fff', 'media' => ['mobile' => $private->getId(), 'desktop' => $second->getId()]],
            ['title' => 'Tablet', 'headingTag' => 'h3', 'media' => ['tablet' => $first->getId(), 'desktop' => $second->getId()]],
            ['title' => 'Repeat', 'media' => ['mobile' => $first->getId(), 'tablet' => $second->getId(), 'desktop' => $first->getId()]],
            ['title' => 'Mobile', 'media' => ['mobile' => $first->getId(), 'tablet' => $private->getId()]],
        ], ['media_' => new MediaCollection([$second, $empty, $private, $document, $first, $spatial])]);

        self::assertSame(['Missing', 'Invalid', 'Desktop', 'Tablet', 'Repeat', 'Mobile'], array_map(static fn (SliderSlide $slide) => $slide->getTitle(), $items));
        self::assertSame('views_theme_cms_slider_slide', $items[0]->getApiAlias());
        self::assertSame($id, $items[2]->getId());
        self::assertSame('h2', $items[2]->getHeadingTag());
        self::assertSame('h3', $items[3]->getHeadingTag());
        self::assertNull($items[0]->getBackgroundColor());
        self::assertSame('#123456', $items[1]->getBackgroundColor());
        self::assertNull($items[2]->getBackgroundColor());
        self::assertSame([null, null, null], array_values($items[0]->getEffectiveMedia()));
        self::assertSame([null, null, null], array_values($items[1]->getEffectiveMedia()));
        self::assertSame([$second, $second, $second], array_values($items[2]->getEffectiveMedia()));
        self::assertSame([$first, $first, $second], array_values($items[3]->getEffectiveMedia()));
        self::assertSame([$first, $second, $first], array_values($items[4]->getEffectiveMedia()));
        self::assertSame([$first, $first, $first], array_values($items[5]->getEffectiveMedia()));
        self::assertEqualsCanonicalizing([MediaRoute::buildName($first->getId()), MediaRoute::buildName($second->getId())], $this->tags);
    }

    public function testCustomUrlsAndLinkPresentation(): void
    {
        $valid = ['https://example.test/shop?ref=1', 'http://example.test', '/shop', '#menu'];
        $invalid = ['', ' ', '#', '//example.test', 'https://', 'javascript:alert(1)', 'data:text/html,test', "/a\nb", '/\\evil', ['url']];
        $items = $this->enrich(array_map(static fn ($url) => [
            'linkType' => 'url', 'url' => $url, 'newTab' => true, 'linkStyle' => 'button', 'buttonLabel' => ' Shop ',
        ], array_merge($valid, $invalid)));
        self::assertTrue($items[0]->getNewTab());
        self::assertSame('button', $items[0]->getLinkStyle());
        self::assertSame('Shop', $items[0]->getButtonLabel());
        self::assertSame(array_merge($valid, array_fill(0, \count($invalid), null)), array_map(static fn (SliderSlide $slide) => $slide->getUrl(), $items));
    }

    public function testOnlyActiveAssignedTargetsGenerateSeoLinksAndUnavailableTargetsAreTagged(): void
    {
        $variant = $this->product();
        $variant->setParentId(Uuid::randomHex());
        $inactive = $this->product();
        $inactive->setActive(false);
        $parent = $this->product();
        $parent->setChildCount(1);
        $unavailable = $this->product();
        $unavailable->setChildCount(2);
        $this->products->expects(self::once())->method('aggregate')->willReturn(new AggregationResultCollection([
            new TermsResult('parents', [new Bucket($parent->getId(), 1, null)]),
        ]));
        $page = new LandingPageEntity();
        $page->setId(Uuid::randomHex());
        $page->setActive(true);
        $page->setCmsPageId(Uuid::randomHex());
        $blank = clone $page;
        $blank->setId(Uuid::randomHex());
        $blank->setCmsPageId(null);
        $inactivePage = clone $page;
        $inactivePage->setId(Uuid::randomHex());
        $inactivePage->setActive(false);
        $missing = Uuid::randomHex();

        $items = $this->enrich([
            ['linkType' => 'landing_page', 'landingPageId' => $page->getId()],
            ['linkType' => 'product', 'productId' => $variant->getId()],
            ['linkType' => 'product', 'productId' => $parent->getId()],
            ['linkType' => 'product', 'productId' => $inactive->getId()],
            ['linkType' => 'product', 'productId' => $unavailable->getId()],
            ['linkType' => 'landing_page', 'landingPageId' => $missing],
            ['linkType' => 'landing_page', 'landingPageId' => $blank->getId()],
            ['linkType' => 'landing_page', 'landingPageId' => $inactivePage->getId()],
        ], [
            'products_' => new SalesChannelProductCollection([$inactive, $variant, $unavailable, $parent]),
            'landing_pages_' => new LandingPageCollection([$blank, $page, $inactivePage]),
        ]);

        self::assertSame([
            'frontend.landing.page?landingPageId=' . $page->getId(),
            'frontend.detail.page?productId=' . $variant->getId(),
            'frontend.detail.page?productId=' . $parent->getId(),
            null, null, null, null, null,
        ], array_map(static fn (SliderSlide $slide) => $slide->getUrl(), $items));
        self::assertContains(EntityCacheKeyGenerator::buildProductTag($variant->getParentId()), $this->tags);
        self::assertContains(LandingPageRoute::buildName($missing), $this->tags);
        self::assertContains(LandingPageRoute::buildName($page->getId()), $this->tags);
    }

    public function testCategoryMembershipAndRedirects(): void
    {
        $category = new CategoryEntity();
        $category->setActive(true);
        $category->setType(CategoryDefinition::TYPE_PAGE);
        $category->setPath('|' . $this->channel->getNavigationCategoryId() . '|');
        $categories = [];
        foreach (['page', 'outside', 'inactive', 'folder', 'loop', 'external', 'unsafe', 'product', 'deleted'] as $name) {
            $categories[$name] = clone $category;
            $categories[$name]->setId(Uuid::randomHex());
        }
        $categories['outside']->setPath(null);
        $categories['inactive']->setActive(false);
        $categories['folder']->setType(CategoryDefinition::TYPE_FOLDER);
        $product = $this->product();
        $deleted = Uuid::randomHex();
        foreach ([
            'loop' => ['linkType' => 'category', 'internalLink' => $categories['loop']->getId()],
            'external' => ['linkType' => 'external', 'externalLink' => '/sale'],
            'unsafe' => ['linkType' => 'external', 'externalLink' => 'javascript:alert(0)'],
            'product' => ['linkType' => 'product', 'internalLink' => $product->getId()],
            'deleted' => ['linkType' => 'product', 'internalLink' => $deleted],
        ] as $name => $translation) {
            $categories[$name]->setType(CategoryDefinition::TYPE_LINK);
            $categories[$name]->setTranslated($translation);
        }
        $this->products->expects(self::once())->method('search')->with(self::callback(
            static fn (Criteria $criteria) => $criteria->getIds() === [$product->getId(), $deleted],
        ))->willReturn($this->searchResult(new SalesChannelProductCollection([$product])));
        $items = $this->enrich(array_map(static fn (CategoryEntity $entry) => [
            'linkType' => 'category', 'categoryId' => $entry->getId(),
        ], array_values($categories)), ['categories_' => new CategoryCollection($categories)]);

        self::assertSame([
            '/category/' . $categories['page']->getId(), null, null, null, null, '/sale', null,
            'frontend.detail.page?productId=' . $product->getId(), null,
        ], array_map(static fn (SliderSlide $slide) => $slide->getUrl(), $items));
        self::assertContains(NavigationRoute::ALL_TAG, $this->tags);
        self::assertContains(CategoryRoute::buildName($categories['page']->getId()), $this->tags);
        self::assertContains(EntityCacheKeyGenerator::buildProductTag($deleted), $this->tags);
    }

    private function slot(array $items): CmsSlotEntity
    {
        $slot = new CmsSlotEntity();
        $slot->setId(Uuid::randomHex());
        $slot->setFieldConfig(new FieldConfigCollection([new FieldConfig('items', FieldConfig::SOURCE_STATIC, $items)]));

        return $slot;
    }

    private function image(): MediaEntity
    {
        $media = new MediaEntity();
        $media->setId(Uuid::randomHex());
        $media->setMimeType('image/jpeg');
        $media->setUrl('/slide.jpg');

        return $media;
    }

    private function product(): SalesChannelProductEntity
    {
        $product = new SalesChannelProductEntity();
        $product->setId(Uuid::randomHex());
        $product->setActive(true);

        return $product;
    }

    /** @return list<SliderSlide> */
    private function enrich(array $items, array $collections = []): array
    {
        $slot = $this->slot(array_map(fn (array $item) => $item + [
            'title' => 'Slide', 'media' => ['mobile' => $this->image->getId()],
        ], $items));
        $result = new ElementDataCollection();
        $collections['media_'] ??= new MediaCollection([$this->image]);
        foreach ($collections as $prefix => $collection) {
            $result->add($prefix . $slot->getUniqueIdentifier(), $this->searchResult($collection));
        }
        $this->resolver->enrich($slot, $this->context, $result);

        return $slot->getData()->getItems();
    }

    private function searchResult(EntityCollection $collection): EntitySearchResult
    {
        return new EntitySearchResult(
            $collection->first()->getApiAlias(), $collection->count(), $collection, null, new Criteria(), Context::createDefaultContext(),
        );
    }
}
