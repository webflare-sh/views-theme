<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\SalesChannel\CategoryRoute;
use Shopware\Core\Content\Category\SalesChannel\NavigationRoute;
use Shopware\Core\Content\Category\Service\AbstractCategoryUrlGenerator;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\LandingPage\LandingPageDefinition;
use Shopware\Core\Content\LandingPage\LandingPageEntity;
use Shopware\Core\Content\LandingPage\SalesChannel\LandingPageRoute;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\SalesChannel\MediaRoute;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\AbstractProductCloseoutFilterFactory;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\Cache\EntityCacheKeyGenerator;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\TermsAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\Bucket\TermsResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Webflare\ViewsTheme\Service\ProductDetailUrlBuilder;
use Webflare\ViewsTheme\Struct\SliderSlide;
use Webflare\ViewsTheme\Struct\SliderStruct;

class SliderCmsElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'views-slider';

    private const TARGETS = [
        'category' => ['categoryId', 'categories_', CategoryDefinition::class],
        'product' => ['productId', 'products_', ProductDefinition::class],
        'landing_page' => ['landingPageId', 'landing_pages_', LandingPageDefinition::class],
    ];
    private const MAX_REDIRECTS = 5;

    public function __construct(
        private readonly AbstractCategoryUrlGenerator $categoryUrlGenerator,
        private readonly ProductDetailUrlBuilder $productDetailUrlBuilder,
        private readonly SeoUrlPlaceholderHandlerInterface $seoUrlPlaceholderHandler,
        private readonly CacheTagCollector $cacheTagCollector,
        private readonly SystemConfigService $systemConfig,
        private readonly AbstractProductCloseoutFilterFactory $productCloseoutFilterFactory,
        private readonly EntityRepository $categoryRepository,
        private readonly SalesChannelRepository $productRepository,
        private readonly EntityRepository $landingPageRepository,
    ) {
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $items = $this->readItems($slot);
        $images = [];
        foreach ($items as $item) {
            foreach ($item['media'] as $id) {
                $images[$id] = true;
            }
        }

        $collection = new CriteriaCollection();
        $suffix = $slot->getUniqueIdentifier();
        if ($images) {
            $collection->add('media_' . $suffix, MediaDefinition::class, new Criteria(array_keys($images)));
        }
        foreach ($this->targetIds($items) as $type => $ids) {
            [, $prefix, $definition] = self::TARGETS[$type];
            $criteria = $this->criteria($type, array_keys($ids), $resolverContext->getSalesChannelContext());
            $collection->add($prefix . $suffix, $definition, $criteria);
        }

        return $collection->all() ? $collection : null;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $items = $this->readItems($slot);
        $suffix = $slot->getUniqueIdentifier();
        $images = $result->get('media_' . $suffix)?->getEntities();
        $urls = $this->resolveUrls($this->targetIds($items), $result, $suffix, $resolverContext->getSalesChannelContext());
        $slides = [];
        $tags = [];
        foreach ($items as $index => $item) {
            $type = $item['linkType'];
            $slide = new SliderSlide(
                id: $this->uuid($item['id'] ?? null) ?? Uuid::fromStringToHex($suffix . '-' . $index),
                title: \is_string($item['title'] ?? null) ? $item['title'] : '',
                headingTag: \is_string($item['headingTag'] ?? null) ? $item['headingTag'] : 'h2',
                description: \is_string($item['description'] ?? null) ? $item['description'] : '',
                media: array_map(static fn (string $id) => $images?->get($id), $item['media']),
                url: $type === 'url' ? $this->customUrl($item['url'] ?? null) : ($urls[$type][$item['targetId']] ?? null),
                newTab: ($item['newTab'] ?? false) === true,
                linkStyle: ($item['linkStyle'] ?? null) === 'button' ? 'button' : 'full',
                buttonLabel: \is_string($item['buttonLabel'] ?? null) ? $item['buttonLabel'] : '',
                backgroundColor: \is_string($item['backgroundColor'] ?? null) ? $item['backgroundColor'] : null,
                alignment: \is_string($item['alignment'] ?? null) ? $item['alignment'] : 'start',
            );
            foreach (array_filter($slide->getMedia()) as $image) {
                $tags[MediaRoute::buildName($image->getId())] = true;
            }
            if ($slide->isRenderable()) {
                $slides[] = $slide;
            }
        }

        foreach ($tags as $tag => $_) {
            $this->cacheTagCollector->addTag($tag);
        }
        $slot->setData(new SliderStruct($slides));
    }

    /** @return array<int, array<string, mixed>> */
    private function readItems(CmsSlotEntity $slot): array
    {
        $field = $slot->getFieldConfig()->get('items');
        $items = $field?->isStatic() ? $field->getValue() : null;
        if (!\is_array($items) || !array_is_list($items)) {
            return [];
        }

        $slides = [];
        foreach ($items as $index => $item) {
            if (!\is_array($item) || array_is_list($item)) {
                continue;
            }

            $configured = \is_array($item['media'] ?? null) ? $item['media'] : [];
            $media = [];
            foreach (['mobile', 'tablet', 'desktop'] as $viewport) {
                $media[$viewport] = CmsMedia::id($configured[$viewport] ?? null);
            }

            $type = \is_string($item['linkType'] ?? null) ? $item['linkType'] : 'none';
            $item['media'] = array_filter($media);
            $item['linkType'] = $type;
            $item['targetId'] = isset(self::TARGETS[$type]) ? $this->uuid($item[self::TARGETS[$type][0]] ?? null) : null;
            $slides[$index] = $item;
        }

        return $slides;
    }

    private function uuid(mixed $id): ?string
    {
        return \is_string($id) && Uuid::isValid($id) ? $id : null;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, array<string, true>>
     */
    private function targetIds(array $items): array
    {
        $ids = [];
        foreach ($items as $item) {
            if ($item['targetId'] !== null) {
                $ids[$item['linkType']][$item['targetId']] = true;
            }
        }

        return $ids;
    }

    /** @param list<string>|null $ids */
    private function criteria(string $type, ?array $ids, SalesChannelContext $context): Criteria
    {
        $criteria = new Criteria($ids);
        if ($type === 'product') {
            $channelId = $context->getSalesChannelId();
            $criteria->addFilter(new ProductAvailableFilter($channelId, ProductVisibilityDefinition::VISIBILITY_LINK));
            if ($this->systemConfig->getBool('core.listing.hideCloseoutProductsWhenOutOfStock', $channelId)) {
                $criteria->addFilter($this->productCloseoutFilterFactory->create($context));
            }
        } else {
            $criteria->addFilter(new EqualsFilter('active', true));
            if ($type === 'landing_page') {
                $criteria->addFilter(new EqualsFilter('salesChannels.id', $context->getSalesChannelId()));
            }
        }

        return $criteria;
    }

    /**
     * @param array<string, array<string, true>> $ids
     * @return array<string, array<string, ?string>>
     */
    private function resolveUrls(array $ids, ElementDataCollection $result, string $suffix, SalesChannelContext $context): array
    {
        $urls = $redirects = [];
        $entities = [];
        foreach ($ids as $type => $requested) {
            $matches = $result->get(self::TARGETS[$type][1] . $suffix)?->getEntities();
            foreach ($requested as $id => $_) {
                $entities[$type][$id] = $matches?->get($id);
            }
        }

        // Category links can introduce further destinations after the slot criteria have run.
        $batch = $entities['category'] ?? [];
        if ($batch) {
            $this->cacheTagCollector->addTag(NavigationRoute::ALL_TAG);
        }
        for ($depth = 0; $batch && $depth <= self::MAX_REDIRECTS; ++$depth) {
            $next = [];
            foreach ($batch as $id => $category) {
                $this->cacheTagCollector->addTag(CategoryRoute::buildName($id));
                if (!$category instanceof CategoryEntity || !$this->inChannel($category, $context->getSalesChannel())) {
                    continue;
                }

                if ($category->getType() === CategoryDefinition::TYPE_PAGE) {
                    $url = $this->categoryUrlGenerator->generate($category, $context->getSalesChannel());
                    $urls['category'][$id] = trim((string) $url) ?: null;
                    continue;
                }
                if ($category->getType() !== CategoryDefinition::TYPE_LINK) {
                    continue;
                }

                $linkType = $category->getTranslation('linkType');
                if ($linkType === CategoryDefinition::LINK_TYPE_EXTERNAL) {
                    $urls['category'][$id] = $this->customUrl($category->getTranslation('externalLink'));
                    continue;
                }
                $target = $this->uuid($category->getTranslation('internalLink'));
                if ($depth === self::MAX_REDIRECTS || !\is_string($linkType) || !isset(self::TARGETS[$linkType]) || $target === null) {
                    continue;
                }
                $redirects[$id] = [$linkType, $target];
                if (!\array_key_exists($target, $entities[$linkType] ?? [])) {
                    $next[$linkType][$target] = null;
                }
            }

            foreach ($next as $type => $requested) {
                $criteria = $this->criteria($type, array_keys($requested), $context);
                $matches = match ($type) {
                    'category' => $this->categoryRepository->search($criteria, $context->getContext()),
                    'product' => $this->productRepository->search($criteria, $context),
                    'landing_page' => $this->landingPageRepository->search($criteria, $context->getContext()),
                };
                foreach ($requested as $id => $_) {
                    $next[$type][$id] = $entities[$type][$id] = $matches->getEntities()->get($id);
                }
            }
            $batch = $next['category'] ?? [];
        }

        $urls['product'] = $this->productUrls($entities['product'] ?? [], $context);
        foreach ($entities['landing_page'] ?? [] as $id => $page) {
            $this->cacheTagCollector->addTag(LandingPageRoute::buildName($id));
            if ($page instanceof LandingPageEntity && $page->isActive() && $page->getCmsPageId()) {
                $urls['landing_page'][$id] = $this->seoUrlPlaceholderHandler->generate('frontend.landing.page', ['landingPageId' => $id]);
            }
        }

        foreach ($redirects as $id => [$type, $target]) {
            for ($hop = 1; $hop < self::MAX_REDIRECTS && $type === 'category' && isset($redirects[$target]); ++$hop) {
                [$type, $target] = $redirects[$target];
            }
            if ($type !== 'category' || !isset($redirects[$target])) {
                $urls['category'][$id] = $urls[$type][$target] ?? null;
            }
        }

        return $urls;
    }

    /**
     * @param array<string, ?SalesChannelProductEntity> $products
     * @return array<string, string>
     */
    private function productUrls(array $products, SalesChannelContext $context): array
    {
        $urls = $tags = [];
        $parents = [];
        foreach ($products as $id => $product) {
            $tags[EntityCacheKeyGenerator::buildProductTag($id)] = true;
            if (!$product instanceof SalesChannelProductEntity || !$product->getActive()) {
                continue;
            }
            if ($product->getParentId()) {
                $tags[EntityCacheKeyGenerator::buildProductTag($product->getParentId())] = true;
            }
            if ($product->getChildCount() > 0) {
                $parents[] = $id;
            } else {
                $urls[$id] = $this->productDetailUrlBuilder->forProductId($id);
            }
        }
        if ($parents) {
            $criteria = $this->criteria('product', null, $context)
                ->addFilter(new EqualsAnyFilter('product.parentId', $parents))
                ->addAggregation(new TermsAggregation('parents', 'product.parentId'));
            $available = $this->productRepository->aggregate($criteria, $context)->get('parents');
            if ($available instanceof TermsResult) {
                foreach ($available->getKeys() as $id) {
                    $urls[$id] = $this->productDetailUrlBuilder->forProductId($id);
                }
            }
        }

        foreach ($tags as $tag => $_) {
            $this->cacheTagCollector->addTag($tag);
        }

        return $urls;
    }

    private function inChannel(CategoryEntity $category, SalesChannelEntity $channel): bool
    {
        $roots = [$channel->getNavigationCategoryId(), $channel->getServiceCategoryId(), $channel->getFooterCategoryId()];
        foreach (array_filter($roots) as $root) {
            if ($category->getId() === $root || str_contains((string) $category->getPath(), '|' . $root . '|')) {
                return $category->getActive();
            }
        }

        return false;
    }

    private function customUrl(mixed $url): ?string
    {
        if (!\is_string($url) || preg_match('/[\x00-\x1f\x7f]/', $url)) {
            return null;
        }
        $url = trim($url);
        if (str_contains($url, '\\') || preg_match('/\s/', $url)) {
            return null;
        }
        if (preg_match('~^(?:/(?!/)|#.+)~', $url)) {
            return $url;
        }

        return preg_match('~^https?://~i', $url) && filter_var($url, \FILTER_VALIDATE_URL) ? $url : null;
    }
}
