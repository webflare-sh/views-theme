<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Cms;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\SalesChannel\MediaRoute;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Struct\NewsletterStruct;

class NewsletterCmsElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'views-newsletter';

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
        $mediaId = $this->readMediaId($slot);
        if ($mediaId === null) {
            return null;
        }

        $collection = new CriteriaCollection();
        $collection->add(self::KEY_MEDIA . $slot->getUniqueIdentifier(), MediaDefinition::class, new Criteria([$mediaId]));

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $color = $slot->getFieldConfig()->get('backgroundColor');
        $value = $color?->isStatic() ? $color->getValue() : null;
        $struct = new NewsletterStruct(\is_string($value) ? $value : null);
        $slot->setData($struct);

        $mediaId = $this->readMediaId($slot);
        if ($mediaId === null) {
            return;
        }

        $media = $result->get(self::KEY_MEDIA . $slot->getUniqueIdentifier())?->getEntities()->get($mediaId);
        if (!$media instanceof MediaEntity
            || $media->isPrivate()
            || $media->isSpatial()
            || trim($media->getUrl()) === ''
            || !preg_match('~^image/[a-z0-9.+-]+$~iD', (string) $media->getMimeType())
        ) {
            return;
        }

        $struct->setMedia($media);
        $this->cacheTagCollector->addTag(MediaRoute::buildName($mediaId));
    }

    private function readMediaId(CmsSlotEntity $slot): ?string
    {
        $field = $slot->getFieldConfig()->get('media');
        $id = $field?->getValue();

        return $field?->isStatic() && \is_string($id) && Uuid::isValid($id) ? $id : null;
    }
}
