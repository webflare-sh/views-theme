<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Cms;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\FieldConfig;
use Shopware\Core\Content\Cms\DataResolver\FieldConfigCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingLoader;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingRoute;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\ProductStream\ProductStreamCollection;
use Shopware\Core\Content\ProductStream\ProductStreamDefinition;
use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Content\ProductStream\ProductStreamException;
use Shopware\Core\Content\ProductStream\Service\AbstractProductStreamBuilder;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Cache\EntityCacheKeyGenerator;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Webflare\ViewsTheme\Cms\ProductGroupsTabCmsElementResolver;
use Webflare\ViewsTheme\Struct\ProductGroupsTabItem;
use Webflare\ViewsTheme\Struct\ProductGroupsTabStruct;

final class ProductGroupsTabCmsElementResolverTest extends TestCase
{
    public function testType(): void
    {
        $resolver = $this->createResolver();

        self::assertSame('views-product-groups-tab', $resolver->getType());
    }

    public function testCollectReturnsNullWhenNoValidGroups(): void
    {
        $resolver = $this->createResolver();
        $slot = $this->createSlot([
            ['id' => 'g1', 'sourceType' => 'product_stream', 'productStreamId' => null],
            ['id' => 'g2', 'sourceType' => 'category', 'categoryId' => 'not-a-uuid'],
        ]);

        self::assertNull($resolver->collect($slot, $this->createResolverContext()));
    }

    public function testCollectBatchesUniqueStreamAndCategoryIds(): void
    {
        $streamId = Uuid::randomHex();
        $categoryId = Uuid::randomHex();
        $slot = $this->createSlot([
            ['id' => 'g1', 'sourceType' => 'product_stream', 'productStreamId' => $streamId],
            ['id' => 'g2', 'sourceType' => 'product_stream', 'productStreamId' => $streamId],
            ['id' => 'g3', 'sourceType' => 'category', 'categoryId' => $categoryId],
        ]);

        $collection = $this->createResolver()->collect($slot, $this->createResolverContext());

        self::assertNotNull($collection);
        $all = $collection->all();
        self::assertArrayHasKey(ProductStreamDefinition::class, $all);
        self::assertArrayHasKey(CategoryDefinition::class, $all);
        self::assertSame([$streamId], $all[ProductStreamDefinition::class]['product_streams_' . $slot->getUniqueIdentifier()]->getIds());
        self::assertSame([$categoryId], $all[CategoryDefinition::class]['categories_' . $slot->getUniqueIdentifier()]->getIds());
    }

    public function testEnrichResolvesProductStreamAndCategoryTabsWithFallbackNamesAndButtonRules(): void
    {
        $streamId = Uuid::randomHex();
        $categoryId = Uuid::randomHex();
        $folderCategoryId = Uuid::randomHex();

        $stream = new ProductStreamEntity();
        $stream->setId($streamId);
        $stream->setName('Stream Raw');
        $stream->setTranslated(['name' => 'Bestseller']);

        $category = new CategoryEntity();
        $category->setId($categoryId);
        $category->setActive(true);
        $category->setType(CategoryDefinition::TYPE_PAGE);
        $category->setProductAssignmentType(CategoryDefinition::PRODUCT_ASSIGNMENT_TYPE_PRODUCT);
        $category->setName('Category Raw');
        $category->setTranslated(['name' => 'HPL']);

        $folder = new CategoryEntity();
        $folder->setId($folderCategoryId);
        $folder->setActive(true);
        $folder->setType(CategoryDefinition::TYPE_FOLDER);
        $folder->setProductAssignmentType(CategoryDefinition::PRODUCT_ASSIGNMENT_TYPE_PRODUCT);
        $folder->setName('Folder');

        $streamProducts = $this->products('p-stream-1');
        $categoryProducts = $this->products('p-cat-1', 'p-cat-2');
        $folderProducts = $this->products('p-folder-1');

        $loadedCriteria = [];
        $listingLoader = $this->createMock(ProductListingLoader::class);
        $listingLoader->expects(self::exactly(3))
            ->method('load')
            ->willReturnCallback(function (Criteria $criteria) use (&$loadedCriteria, $streamProducts, $categoryProducts, $folderProducts): EntitySearchResult {
                $loadedCriteria[] = $criteria;
                $entities = match (\count($loadedCriteria)) {
                    1 => $streamProducts,
                    2 => $categoryProducts,
                    default => $folderProducts,
                };

                return new EntitySearchResult(
                    ProductDefinition::ENTITY_NAME,
                    $entities->count(),
                    $entities,
                    null,
                    $criteria,
                    Context::createDefaultContext(),
                );
            });

        $resolverContext = $this->createResolverContext();
        $streamBuilder = $this->createMock(AbstractProductStreamBuilder::class);
        $streamBuilder->expects(self::once())
            ->method('enrichCriteria')
            ->with(
                self::isInstanceOf(Criteria::class),
                $streamId,
                self::identicalTo($resolverContext->getSalesChannelContext()->getContext()),
            );

        $tags = [];
        $cacheTagCollector = $this->createStub(CacheTagCollector::class);
        $cacheTagCollector->method('addTag')
            ->willReturnCallback(static function (string ...$added) use (&$tags): void {
                array_push($tags, ...$added);
            });

        $resolver = $this->createResolver($listingLoader, $streamBuilder, $cacheTagCollector);
        $slot = $this->createSlot([
            [
                'id' => 'tab-1',
                'sourceType' => 'product_stream',
                'productStreamId' => $streamId,
                'name' => '',
                'showCategoryButton' => true,
            ],
            [
                'id' => 'tab-2',
                'sourceType' => 'category',
                'categoryId' => $categoryId,
                'name' => 'Custom HPL',
                'showCategoryButton' => true,
            ],
            [
                'id' => 'tab-3',
                'sourceType' => 'category',
                'categoryId' => $folderCategoryId,
                'name' => '',
                'showCategoryButton' => true,
            ],
        ], productLimit: 8);

        $dataCollection = new ElementDataCollection();
        $dataCollection->add('product_streams_' . $slot->getUniqueIdentifier(), new EntitySearchResult(
            ProductStreamDefinition::ENTITY_NAME,
            1,
            new ProductStreamCollection([$stream]),
            null,
            new Criteria(),
            Context::createDefaultContext(),
        ));
        $dataCollection->add('categories_' . $slot->getUniqueIdentifier(), new EntitySearchResult(
            CategoryDefinition::ENTITY_NAME,
            2,
            new CategoryCollection([$category, $folder]),
            null,
            new Criteria(),
            Context::createDefaultContext(),
        ));

        $resolver->enrich($slot, $resolverContext, $dataCollection);

        $data = $slot->getData();
        self::assertInstanceOf(ProductGroupsTabStruct::class, $data);
        $tabs = $data->getTabs();
        self::assertCount(3, $tabs);

        self::assertSame('Bestseller', $tabs[0]->getName());
        self::assertSame(ProductGroupsTabItem::SOURCE_PRODUCT_STREAM, $tabs[0]->getSourceType());
        self::assertNull($tabs[0]->getCategoryId());
        self::assertFalse($tabs[0]->isShowCategoryButton());
        self::assertSame($streamProducts, $tabs[0]->getProducts());

        self::assertSame('Custom HPL', $tabs[1]->getName());
        self::assertSame(ProductGroupsTabItem::SOURCE_CATEGORY, $tabs[1]->getSourceType());
        self::assertSame($categoryId, $tabs[1]->getCategoryId());
        self::assertTrue($tabs[1]->isShowCategoryButton());
        self::assertSame($categoryProducts, $tabs[1]->getProducts());

        self::assertSame('Folder', $tabs[2]->getName());
        self::assertSame($folderCategoryId, $tabs[2]->getCategoryId());
        self::assertFalse($tabs[2]->isShowCategoryButton());

        self::assertSame(8, $loadedCriteria[0]->getLimit());
        self::assertTrue($this->hasCategoryFilter($loadedCriteria[1], $categoryId));
        self::assertContains(EntityCacheKeyGenerator::buildStreamTag($streamId), $tags);
        self::assertContains(ProductListingRoute::buildName($categoryId), $tags);
    }

    public function testEnrichHandlesStreamBackedCategoryAndSkipsBrokenStreamSafely(): void
    {
        $brokenStreamId = Uuid::randomHex();
        $categoryStreamId = Uuid::randomHex();
        $categoryId = Uuid::randomHex();

        $brokenStream = new ProductStreamEntity();
        $brokenStream->setId($brokenStreamId);
        $brokenStream->setName('Broken');

        $category = new CategoryEntity();
        $category->setId($categoryId);
        $category->setActive(true);
        $category->setType(CategoryDefinition::TYPE_PAGE);
        $category->setProductAssignmentType(CategoryDefinition::PRODUCT_ASSIGNMENT_TYPE_PRODUCT_STREAM);
        $category->setProductStreamId($categoryStreamId);
        $category->setTranslated(['name' => 'Furnier']);

        $products = $this->products('p-1');
        $listingLoader = $this->createMock(ProductListingLoader::class);
        $listingLoader->expects(self::once())
            ->method('load')
            ->willReturn(new EntitySearchResult(
                ProductDefinition::ENTITY_NAME,
                1,
                $products,
                null,
                new Criteria(),
                Context::createDefaultContext(),
            ));

        $streamBuilder = $this->createMock(AbstractProductStreamBuilder::class);
        $streamBuilder->expects(self::exactly(2))
            ->method('enrichCriteria')
            ->willReturnCallback(static function (Criteria $criteria, string $id) use ($brokenStreamId): void {
                if ($id === $brokenStreamId) {
                    throw ProductStreamException::noFilters($id);
                }
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $resolver = $this->createResolver($listingLoader, $streamBuilder, logger: $logger);
        $slot = $this->createSlot([
            ['id' => 'broken', 'sourceType' => 'product_stream', 'productStreamId' => $brokenStreamId],
            ['id' => 'cat', 'sourceType' => 'category', 'categoryId' => $categoryId, 'showCategoryButton' => false],
        ]);

        $dataCollection = new ElementDataCollection();
        $dataCollection->add('product_streams_' . $slot->getUniqueIdentifier(), new EntitySearchResult(
            ProductStreamDefinition::ENTITY_NAME,
            1,
            new ProductStreamCollection([$brokenStream]),
            null,
            new Criteria(),
            Context::createDefaultContext(),
        ));
        $dataCollection->add('categories_' . $slot->getUniqueIdentifier(), new EntitySearchResult(
            CategoryDefinition::ENTITY_NAME,
            1,
            new CategoryCollection([$category]),
            null,
            new Criteria(),
            Context::createDefaultContext(),
        ));

        $resolver->enrich($slot, $this->createResolverContext(), $dataCollection);

        $data = $slot->getData();
        self::assertInstanceOf(ProductGroupsTabStruct::class, $data);
        self::assertCount(1, $data->getTabs());
        self::assertSame('Furnier', $data->getTabs()[0]->getName());
        self::assertFalse($data->getTabs()[0]->isShowCategoryButton());
    }

    private function createResolver(
        ?ProductListingLoader $listingLoader = null,
        ?AbstractProductStreamBuilder $streamBuilder = null,
        ?CacheTagCollector $cacheTagCollector = null,
        ?LoggerInterface $logger = null,
    ): ProductGroupsTabCmsElementResolver {
        return new ProductGroupsTabCmsElementResolver(
            $listingLoader ?? $this->createStub(ProductListingLoader::class),
            $streamBuilder ?? $this->createStub(AbstractProductStreamBuilder::class),
            $cacheTagCollector ?? $this->createStub(CacheTagCollector::class),
            $logger ?? $this->createStub(LoggerInterface::class),
        );
    }

    /**
     * @param list<array<string, mixed>> $groups
     */
    private function createSlot(array $groups, ?int $productLimit = null): CmsSlotEntity
    {
        $slot = new CmsSlotEntity();
        $slot->setId(Uuid::randomHex());
        $slot->setType(ProductGroupsTabCmsElementResolver::TYPE);

        $configs = [new FieldConfig('groups', FieldConfig::SOURCE_STATIC, $groups)];
        if ($productLimit !== null) {
            $configs[] = new FieldConfig('productLimit', FieldConfig::SOURCE_STATIC, $productLimit);
        }

        $slot->setFieldConfig(new FieldConfigCollection($configs));

        return $slot;
    }

    private function createResolverContext(): ResolverContext
    {
        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(Uuid::randomHex());
        $context->method('getContext')->willReturn(Context::createDefaultContext());

        return new ResolverContext($context, new Request());
    }

    private function products(string ...$ids): ProductCollection
    {
        $collection = new ProductCollection();
        foreach ($ids as $id) {
            $product = new SalesChannelProductEntity();
            $product->setId($id);
            $collection->add($product);
        }

        return $collection;
    }

    private function hasCategoryFilter(Criteria $criteria, string $categoryId): bool
    {
        foreach ($criteria->getFilters() as $filter) {
            if ($filter instanceof EqualsFilter && $filter->getField() === 'product.categoriesRo.id' && $filter->getValue() === $categoryId) {
                return true;
            }
        }

        return false;
    }
}
