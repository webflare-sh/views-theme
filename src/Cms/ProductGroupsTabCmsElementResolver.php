<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Psr\Log\LoggerInterface;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingLoader;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingRoute;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Content\ProductStream\Exception\NoFilterException;
use Shopware\Core\Content\ProductStream\ProductStreamDefinition;
use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Content\ProductStream\ProductStreamException;
use Shopware\Core\Content\ProductStream\Service\AbstractProductStreamBuilder;
use Shopware\Core\Content\ProductStream\Service\ProductStreamBuilderInterface;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\Cache\EntityCacheKeyGenerator;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\EntityNotFoundException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Webflare\ViewsTheme\Struct\ProductGroupsTabItem;
use Webflare\ViewsTheme\Struct\ProductGroupsTabStruct;

class ProductGroupsTabCmsElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'views-product-groups-tab';

    private const DEFAULT_LIMIT = 12;
    private const MAX_LIMIT = 50;
    private const KEY_STREAMS = 'product_streams_';
    private const KEY_CATEGORIES = 'categories_';

    public function __construct(
        private readonly ProductListingLoader $listingLoader,
        private readonly ProductStreamBuilderInterface|AbstractProductStreamBuilder $productStreamBuilder,
        private readonly CacheTagCollector $cacheTagCollector,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $groups = $this->readGroups($slot);
        if ($groups === []) {
            return null;
        }

        $streamIds = [];
        $categoryIds = [];

        foreach ($groups as $group) {
            $sourceType = $this->normalizeSourceType($group['sourceType'] ?? null);
            if ($sourceType === ProductGroupsTabItem::SOURCE_PRODUCT_STREAM) {
                $id = $this->validUuid($group['productStreamId'] ?? null);
                if ($id !== null) {
                    $streamIds[$id] = $id;
                }
            } elseif ($sourceType === ProductGroupsTabItem::SOURCE_CATEGORY) {
                $id = $this->validUuid($group['categoryId'] ?? null);
                if ($id !== null) {
                    $categoryIds[$id] = $id;
                }
            }
        }

        if ($streamIds === [] && $categoryIds === []) {
            return null;
        }

        $collection = new CriteriaCollection();
        $slotId = $slot->getUniqueIdentifier();

        if ($streamIds !== []) {
            $collection->add(self::KEY_STREAMS . $slotId, ProductStreamDefinition::class, new Criteria(array_values($streamIds)));
        }

        if ($categoryIds !== []) {
            $collection->add(self::KEY_CATEGORIES . $slotId, CategoryDefinition::class, new Criteria(array_values($categoryIds)));
        }

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $struct = new ProductGroupsTabStruct();
        $slot->setData($struct);

        $groups = $this->readGroups($slot);
        if ($groups === []) {
            return;
        }

        $slotId = $slot->getUniqueIdentifier();
        $streams = $result->get(self::KEY_STREAMS . $slotId)?->getEntities();
        $categories = $result->get(self::KEY_CATEGORIES . $slotId)?->getEntities();
        $salesChannelContext = $resolverContext->getSalesChannelContext();
        $limit = $this->resolveLimit($slot);

        $tabs = [];
        foreach ($groups as $index => $group) {
            $sourceType = $this->normalizeSourceType($group['sourceType'] ?? null);
            $customName = \is_string($group['name'] ?? null) ? trim($group['name']) : '';
            $groupId = \is_string($group['id'] ?? null) && $group['id'] !== ''
                ? $group['id']
                : (string) $index;

            if ($sourceType === ProductGroupsTabItem::SOURCE_PRODUCT_STREAM) {
                $streamId = $this->validUuid($group['productStreamId'] ?? null);
                if ($streamId === null) {
                    continue;
                }

                $stream = $streams?->get($streamId);
                if (!$stream instanceof ProductStreamEntity) {
                    continue;
                }

                $products = $this->loadProductStreamProducts($streamId, $limit, $salesChannelContext);
                if ($products === null) {
                    continue;
                }

                $tabs[] = new ProductGroupsTabItem(
                    id: $groupId,
                    name: $customName !== '' ? $customName : $this->translatedProductStreamName($stream),
                    sourceType: ProductGroupsTabItem::SOURCE_PRODUCT_STREAM,
                    products: $products,
                );
                continue;
            }

            if ($sourceType === ProductGroupsTabItem::SOURCE_CATEGORY) {
                $categoryId = $this->validUuid($group['categoryId'] ?? null);
                if ($categoryId === null) {
                    continue;
                }

                $category = $categories?->get($categoryId);
                if (!$category instanceof CategoryEntity || !$category->getActive()) {
                    continue;
                }

                $products = $this->loadCategoryProducts($category, $limit, $salesChannelContext);
                if ($products === null) {
                    continue;
                }

                $showCategoryButton = (bool) ($group['showCategoryButton'] ?? false)
                    && $category->getType() === CategoryDefinition::TYPE_PAGE;

                $tabs[] = new ProductGroupsTabItem(
                    id: $groupId,
                    name: $customName !== '' ? $customName : $this->translatedCategoryName($category),
                    sourceType: ProductGroupsTabItem::SOURCE_CATEGORY,
                    products: $products,
                    categoryId: $categoryId,
                    showCategoryButton: $showCategoryButton,
                );
            }
        }

        $struct->setTabs($tabs);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readGroups(CmsSlotEntity $slot): array
    {
        $raw = $slot->getFieldConfig()->get('groups')?->getValue();
        if (!\is_array($raw)) {
            return [];
        }

        $groups = [];
        foreach ($raw as $entry) {
            if (\is_array($entry)) {
                $groups[] = $entry;
            }
        }

        return $groups;
    }

    private function resolveLimit(CmsSlotEntity $slot): int
    {
        $configured = $slot->getFieldConfig()->get('productLimit')?->getIntValue();
        if ($configured === null || $configured < 1) {
            return self::DEFAULT_LIMIT;
        }

        return min($configured, self::MAX_LIMIT);
    }

    private function normalizeSourceType(mixed $sourceType): ?string
    {
        return match ($sourceType) {
            ProductGroupsTabItem::SOURCE_PRODUCT_STREAM => ProductGroupsTabItem::SOURCE_PRODUCT_STREAM,
            ProductGroupsTabItem::SOURCE_CATEGORY => ProductGroupsTabItem::SOURCE_CATEGORY,
            default => null,
        };
    }

    private function validUuid(mixed $value): ?string
    {
        if (!\is_string($value) || $value === '' || !Uuid::isValid($value)) {
            return null;
        }

        return $value;
    }

    private function loadProductStreamProducts(
        string $streamId,
        int $limit,
        SalesChannelContext $salesChannelContext,
    ): ?ProductCollection {
        $criteria = $this->createBaseCriteria($limit, $salesChannelContext, 'cms::views-product-groups-tab::product-stream');

        if (!$this->applyProductStream($criteria, $streamId, $salesChannelContext)) {
            return null;
        }

        $this->cacheTagCollector->addTag(EntityCacheKeyGenerator::buildStreamTag($streamId));

        return $this->listingLoader->load($criteria, $salesChannelContext)->getEntities();
    }

    private function loadCategoryProducts(
        CategoryEntity $category,
        int $limit,
        SalesChannelContext $salesChannelContext,
    ): ?ProductCollection {
        $categoryId = $category->getId();
        $criteria = $this->createBaseCriteria($limit, $salesChannelContext, 'cms::views-product-groups-tab::category');

        $this->cacheTagCollector->addTag(ProductListingRoute::buildName($categoryId));

        $productStreamId = $category->getProductStreamId();
        if (
            $category->getProductAssignmentType() === CategoryDefinition::PRODUCT_ASSIGNMENT_TYPE_PRODUCT_STREAM
            && \is_string($productStreamId)
            && $productStreamId !== ''
        ) {
            if (!$this->applyProductStream($criteria, $productStreamId, $salesChannelContext)) {
                return null;
            }

            $this->cacheTagCollector->addTag(EntityCacheKeyGenerator::buildStreamTag($productStreamId));
        } else {
            $criteria->addFilter(new EqualsFilter('product.categoriesRo.id', $categoryId));
        }

        return $this->listingLoader->load($criteria, $salesChannelContext)->getEntities();
    }

    private function createBaseCriteria(int $limit, SalesChannelContext $salesChannelContext, string $title): Criteria
    {
        $criteria = new Criteria();
        $criteria->setTitle($title);
        $criteria->setLimit($limit);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_NONE);
        $criteria->addFilter(
            new ProductAvailableFilter(
                $salesChannelContext->getSalesChannelId(),
                ProductVisibilityDefinition::VISIBILITY_ALL,
            ),
        );
        $criteria->addAssociation('cover');
        $criteria->addAssociation('manufacturer');

        return $criteria;
    }

    private function applyProductStream(
        Criteria $criteria,
        string $streamId,
        SalesChannelContext $salesChannelContext,
    ): bool {
        try {
            if ($this->productStreamBuilder instanceof AbstractProductStreamBuilder) {
                $this->productStreamBuilder->enrichCriteria(
                    $criteria,
                    $streamId,
                    $salesChannelContext->getContext(),
                );
            } else {
                $criteria->addFilter(...$this->productStreamBuilder->buildFilters(
                    $streamId,
                    $salesChannelContext->getContext(),
                ));
            }

            return true;
        } catch (EntityNotFoundException|NoFilterException|ProductStreamException $exception) {
            $this->logger->warning(
                'Product stream configured for ViewsTheme product groups tab CMS element could not be resolved.',
                [
                    'productStreamId' => $streamId,
                    'exception' => $exception,
                ],
            );

            return false;
        }
    }

    private function translatedProductStreamName(ProductStreamEntity $stream): string
    {
        $translated = $stream->getTranslation('name');
        if (\is_string($translated) && $translated !== '') {
            return $translated;
        }

        return (string) ($stream->getName() ?? '');
    }

    private function translatedCategoryName(CategoryEntity $category): string
    {
        $translated = $category->getTranslation('name');
        if (\is_string($translated) && $translated !== '') {
            return $translated;
        }

        return (string) ($category->getName() ?? '');
    }
}
