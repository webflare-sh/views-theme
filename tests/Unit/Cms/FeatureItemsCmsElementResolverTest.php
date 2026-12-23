<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Cms;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\FieldConfig;
use Shopware\Core\Content\Cms\DataResolver\FieldConfigCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaType\SpatialObjectType;
use Shopware\Core\Content\Media\SalesChannel\MediaRoute;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Cms\FeatureItemsCmsElementResolver;
use Webflare\ViewsTheme\Struct\FeatureItem;
use Webflare\ViewsTheme\Struct\FeatureItemsStruct;

final class FeatureItemsCmsElementResolverTest extends TestCase
{
    public function testBatchesDistinctIdsAndEnrichesRepeatedImagesInConfiguredOrder(): void
    {
        $first = $this->image();
        $second = $this->image();
        $slot = $this->slot(new FieldConfig('items', FieldConfig::SOURCE_STATIC, [
            ['title' => 'First', 'mediaId' => $first->getId()],
            ['title' => 'Text', 'description' => '<p>Copy</p>', 'mediaId' => 'invalid'],
            ['mediaId' => $second->getId()],
            ['title' => 'Again', 'mediaId' => $first->getId()],
        ]));
        $context = $this->createStub(ResolverContext::class);
        $collected = [];
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::exactly(2))->method('addTag')->willReturnCallback(
            static function (string $tag) use (&$collected): void {
                $collected[] = $tag;
            },
        );
        $resolver = new FeatureItemsCmsElementResolver($tags);
        self::assertSame('views-feature-items', $resolver->getType());

        $criteria = $resolver->collect($slot, $context);
        self::assertNotNull($criteria);
        $key = 'media_' . $slot->getUniqueIdentifier();
        self::assertSame([MediaDefinition::class], array_keys($criteria->all()));
        self::assertSame([$key], array_keys($criteria->all()[MediaDefinition::class]));
        self::assertSame([$first->getId(), $second->getId()], $criteria->all()[MediaDefinition::class][$key]->getIds());

        $resolver->enrich($slot, $context, $this->mediaResult($slot, $second, $this->image(), $first));
        $data = $slot->getData();
        self::assertInstanceOf(FeatureItemsStruct::class, $data);
        self::assertSame('views_theme_cms_feature_items', $data->getApiAlias());
        $items = $data->getItems();
        self::assertSame(['First', 'Text', '', 'Again'], array_map(static fn (FeatureItem $item) => $item->getTitle(), $items));
        self::assertSame('<p>Copy</p>', $items[1]->getDescription());
        self::assertSame([$first, null, $second, $first], array_map(static fn (FeatureItem $item) => $item->getMedia(), $items));
        self::assertSame([MediaRoute::buildName($first->getId()), MediaRoute::buildName($second->getId())], $collected);
    }

    public function testMissingMappedAndMalformedListsAreIgnored(): void
    {
        $resolver = new FeatureItemsCmsElementResolver($this->createStub(CacheTagCollector::class));
        $context = $this->createStub(ResolverContext::class);
        $slots = [
            $this->slot(),
            $this->slot(new FieldConfig('items', FieldConfig::SOURCE_MAPPED, [['mediaId' => Uuid::randomHex()]])),
        ];
        foreach ([null, false, 'bad', [], ['mediaId' => Uuid::randomHex()], [null, 1, [], 'bad']] as $value) {
            $slots[] = $this->slot(new FieldConfig('items', FieldConfig::SOURCE_STATIC, $value));
        }

        foreach ($slots as $slot) {
            self::assertNull($resolver->collect($slot, $context));
            $resolver->enrich($slot, $context, new ElementDataCollection());
            self::assertInstanceOf(FeatureItemsStruct::class, $slot->getData());
            self::assertSame([], $slot->getData()->getItems());
        }
    }

    public function testTextSurvivesWithoutAMediaResult(): void
    {
        $slot = $this->slot(new FieldConfig('items', FieldConfig::SOURCE_STATIC, [
            ['title' => 'Heading', 'description' => [], 'mediaId' => [Uuid::randomHex()]],
            ['title' => false, 'description' => '<p>Copy</p>'],
        ]));
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::never())->method('addTag');
        $resolver = new FeatureItemsCmsElementResolver($tags);
        $context = $this->createStub(ResolverContext::class);

        self::assertNull($resolver->collect($slot, $context));
        $resolver->enrich($slot, $context, new ElementDataCollection());
        $items = $slot->getData()->getItems();
        self::assertCount(2, $items);
        self::assertSame('Heading', $items[0]->getTitle());
        self::assertSame('', $items[0]->getDescription());
        self::assertNull($items[0]->getMedia());
        self::assertSame('', $items[1]->getTitle());
        self::assertSame('<p>Copy</p>', $items[1]->getDescription());
    }

    public function testMissingPrivateSpatialNonImageAndUrlLessMediaLeaveOnlyTextAndNoCacheTags(): void
    {
        $private = $this->image();
        $private->setPrivate(true);
        $document = $this->image();
        $document->setMimeType('application/pdf');
        $spatial = $this->image();
        $spatial->setMediaType(new SpatialObjectType());
        $empty = $this->image();
        $empty->setUrl(' ');
        $unavailable = [$private, $document, $spatial, $empty];
        $config = [['title' => 'Missing', 'mediaId' => Uuid::randomHex()]];
        foreach ($unavailable as $image) {
            $config[] = ['title' => 'Text', 'mediaId' => $image->getId()];
        }
        $slot = $this->slot(new FieldConfig('items', FieldConfig::SOURCE_STATIC, $config));
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::never())->method('addTag');
        $resolver = new FeatureItemsCmsElementResolver($tags);
        $resolver->enrich($slot, $this->createStub(ResolverContext::class), $this->mediaResult($slot, ...$unavailable));

        $items = $slot->getData()->getItems();
        self::assertCount(5, $items);
        foreach ($items as $index => $item) {
            self::assertSame($config[$index]['title'], $item->getTitle());
            self::assertNull($item->getMedia());
        }
    }

    private function slot(FieldConfig ...$fields): CmsSlotEntity
    {
        $slot = new CmsSlotEntity();
        $slot->setId(Uuid::randomHex());
        $slot->setUniqueIdentifier($slot->getId());
        $slot->setFieldConfig(new FieldConfigCollection($fields));

        return $slot;
    }

    private function image(): MediaEntity
    {
        $media = new MediaEntity();
        $media->setId(Uuid::randomHex());
        $media->setMimeType('image/jpeg');
        $media->setUrl('/image.jpg');

        return $media;
    }

    private function mediaResult(CmsSlotEntity $slot, MediaEntity ...$media): ElementDataCollection
    {
        $result = new ElementDataCollection();
        $result->add('media_' . $slot->getUniqueIdentifier(), new EntitySearchResult(
            MediaDefinition::ENTITY_NAME,
            \count($media),
            new MediaCollection($media),
            null,
            new Criteria(),
            Context::createDefaultContext(),
        ));

        return $result;
    }
}
