<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\SalesChannel\NavigationRoute;
use Shopware\Core\Content\Category\Service\AbstractCategoryUrlGenerator;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Struct\CategoriesOverviewItem;
use Webflare\ViewsTheme\Struct\CategoriesOverviewStruct;

class CategoriesOverviewCmsElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'views-categories-overview';

    private const KEY_CATEGORIES = 'categories_';

    public function __construct(
        private readonly AbstractCategoryUrlGenerator $categoryUrlGenerator,
        private readonly CacheTagCollector $cacheTagCollector,
    ) {
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $categoryIds = $this->readCategoryIds($slot);
        if ($categoryIds === []) {
            return null;
        }

        $criteria = new Criteria($categoryIds);
        $criteria->setTitle('cms::views-categories-overview');
        $criteria->addAssociation('media');

        $collection = new CriteriaCollection();
        $collection->add(self::KEY_CATEGORIES . $slot->getUniqueIdentifier(), CategoryDefinition::class, $criteria);

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $struct = new CategoriesOverviewStruct();
        $slot->setData($struct);

        $categoryIds = $this->readCategoryIds($slot);
        if ($categoryIds === []) {
            return;
        }

        $categories = $result->get(self::KEY_CATEGORIES . $slot->getUniqueIdentifier())?->getEntities();
        if ($categories === null) {
            return;
        }

        $salesChannel = $resolverContext->getSalesChannelContext()->getSalesChannel();
        $items = [];

        foreach ($categoryIds as $categoryId) {
            $category = $categories->get($categoryId);
            if (!$category instanceof CategoryEntity || !$category->getActive()) {
                continue;
            }

            $this->cacheTagCollector->addTag(NavigationRoute::buildName($categoryId));

            $linkNewTab = $category->getTranslation('linkNewTab');
            $items[] = new CategoriesOverviewItem(
                id: $categoryId,
                name: $this->translatedCategoryName($category),
                media: $category->getMedia(),
                url: $this->categoryUrlGenerator->generate($category, $salesChannel),
                linkNewTab: \is_bool($linkNewTab) ? $linkNewTab : (bool) ($category->getLinkNewTab() ?? false),
            );
        }

        $struct->setCategories($items);
    }

    /**
     * @return list<string>
     */
    private function readCategoryIds(CmsSlotEntity $slot): array
    {
        $raw = $slot->getFieldConfig()->get('categories')?->getValue();
        if (!\is_array($raw)) {
            return [];
        }

        $unique = [];
        foreach ($raw as $entry) {
            if (\is_string($entry) && $entry !== '' && Uuid::isValid($entry)) {
                $unique[$entry] = $entry;
            }
        }

        return array_values($unique);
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
