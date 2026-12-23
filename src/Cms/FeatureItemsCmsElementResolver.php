<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\SalesChannel\MediaRoute;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Webflare\ViewsTheme\Struct\FeatureItem;
use Webflare\ViewsTheme\Struct\FeatureItemsStruct;

class FeatureItemsCmsElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'views-feature-items';

    private const KEY_MEDIA = 'media_';

    public function __construct(
        private readonly CacheTagCollector $cacheTagCollector,
    ) {
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $ids = [];
        foreach ($this->readItems($slot) as $item) {
            $id = CmsMedia::id($item['mediaId'] ?? null);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }

        if ($ids === []) {
            return null;
        }

        $collection = new CriteriaCollection();
        $collection->add(self::KEY_MEDIA . $slot->getUniqueIdentifier(), MediaDefinition::class, new Criteria(array_values($ids)));

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $entities = $result->get(self::KEY_MEDIA . $slot->getUniqueIdentifier())?->getEntities();
        $images = [];
        $items = [];
        foreach ($this->readItems($slot) as $item) {
            $id = CmsMedia::id($item['mediaId'] ?? null);
            if ($id !== null && !\array_key_exists($id, $images)) {
                $images[$id] = CmsMedia::publicImage($entities?->get($id));
                if ($images[$id] !== null) {
                    $this->cacheTagCollector->addTag(MediaRoute::buildName($id));
                }
            }

            $items[] = new FeatureItem(
                \is_string($item['title'] ?? null) ? $item['title'] : '',
                \is_string($item['description'] ?? null) ? $item['description'] : '',
                $id !== null ? $images[$id] : null,
            );
        }

        $slot->setData(new FeatureItemsStruct($items));
    }

    /** @return iterable<array<string, mixed>> */
    private function readItems(CmsSlotEntity $slot): iterable
    {
        $field = $slot->getFieldConfig()->get('items');
        $items = $field?->isStatic() ? $field->getValue() : null;
        if (!\is_array($items) || !array_is_list($items)) {
            return;
        }

        foreach ($items as $item) {
            if (\is_array($item) && !array_is_list($item)) {
                yield $item;
            }
        }
    }
}
