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
use Webflare\ViewsTheme\Cms\NewsletterCmsElementResolver;
use Webflare\ViewsTheme\Struct\NewsletterStruct;

final class NewsletterCmsElementResolverTest extends TestCase
{
    public function testCollectAndEnrichResolveOnlyTheConfiguredImageAndTagIt(): void
    {
        $media = $this->image();
        $slot = $this->slot(new FieldConfig('media', FieldConfig::SOURCE_STATIC, $media->getId()));
        $context = $this->createStub(ResolverContext::class);
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::once())->method('addTag')->with(MediaRoute::buildName($media->getId()));
        $resolver = new NewsletterCmsElementResolver($tags);
        self::assertSame('views-newsletter', $resolver->getType());

        $criteria = $resolver->collect($slot, $context);
        self::assertNotNull($criteria);
        $key = 'media_' . $slot->getUniqueIdentifier();
        self::assertSame([$media->getId()], $criteria->all()[MediaDefinition::class][$key]->getIds());

        $resolver->enrich($slot, $context, $this->mediaResult($slot, $this->image(), $media));

        $data = $slot->getData();
        self::assertInstanceOf(NewsletterStruct::class, $data);
        self::assertSame('views_theme_cms_newsletter', $data->getApiAlias());
        self::assertSame($media, $data->getMedia());
    }

    public function testOnlyStaticUuidsAreCollected(): void
    {
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::never())->method('addTag');
        $resolver = new NewsletterCmsElementResolver($tags);
        $context = $this->createStub(ResolverContext::class);
        $slots = [
            $this->slot(),
            $this->slot(new FieldConfig('media', FieldConfig::SOURCE_MAPPED, Uuid::randomHex())),
        ];
        foreach ([null, '', 'invalid', [], 123] as $value) {
            $slots[] = $this->slot(new FieldConfig('media', FieldConfig::SOURCE_STATIC, $value));
        }

        foreach ($slots as $slot) {
            self::assertNull($resolver->collect($slot, $context));
            $resolver->enrich($slot, $context, new ElementDataCollection());
            self::assertInstanceOf(NewsletterStruct::class, $slot->getData());
            self::assertNull($slot->getData()->getMedia());
        }
    }

    public function testStaticColorsChooseContrastingCopyWithoutAMediaQuery(): void
    {
        $resolver = new NewsletterCmsElementResolver($this->createStub(CacheTagCollector::class));
        $context = $this->createStub(ResolverContext::class);
        foreach (['#fff' => '#000', '#00F' => '#fff', '#F87060' => '#000', '#757575' => '#fff', '#767676' => '#000'] as $color => $text) {
            $slot = $this->slot(new FieldConfig('backgroundColor', FieldConfig::SOURCE_STATIC, $color));
            self::assertNull($resolver->collect($slot, $context));
            $resolver->enrich($slot, $context, new ElementDataCollection());

            $data = $slot->getData();
            self::assertInstanceOf(NewsletterStruct::class, $data);
            self::assertSame($color, $data->getBackgroundColor());
            self::assertSame($text, $data->getTextColor());
        }
    }

    public function testOnlyOpaqueStaticHexColorsAreAccepted(): void
    {
        $resolver = new NewsletterCmsElementResolver($this->createStub(CacheTagCollector::class));
        $context = $this->createStub(ResolverContext::class);
        $slots = [$this->slot(), $this->slot(new FieldConfig('backgroundColor', FieldConfig::SOURCE_MAPPED, '#abc'))];
        foreach ([null, '', [], 123, '#abcd', '#ffffff00', "#abc\n", '#fff; color:red', '</style>'] as $value) {
            $slots[] = $this->slot(new FieldConfig('backgroundColor', FieldConfig::SOURCE_STATIC, $value));
        }
        foreach ($slots as $slot) {
            $resolver->enrich($slot, $context, new ElementDataCollection());
            $data = $slot->getData();
            self::assertInstanceOf(NewsletterStruct::class, $data);
            self::assertNull($data->getBackgroundColor());
            self::assertNull($data->getTextColor());
        }
    }

    public function testMissingOrUnusableMediaKeepsTheFallbackColor(): void
    {
        $tags = $this->createMock(CacheTagCollector::class);
        $tags->expects(self::never())->method('addTag');
        $resolver = new NewsletterCmsElementResolver($tags);
        $context = $this->createStub(ResolverContext::class);
        $private = $this->image();
        $private->setPrivate(true);
        $document = $this->image();
        $document->setMimeType('application/pdf');
        $spatial = $this->image();
        $spatial->setMediaType(new SpatialObjectType());
        $empty = $this->image();
        $empty->setUrl('');

        foreach ([null, $private, $document, $spatial, $empty] as $media) {
            $slot = $this->slot(
                new FieldConfig('media', FieldConfig::SOURCE_STATIC, $media?->getId() ?? Uuid::randomHex()),
                new FieldConfig('backgroundColor', FieldConfig::SOURCE_STATIC, '#123456'),
            );
            $resolver->enrich($slot, $context, $this->mediaResult($slot, $media ?? $this->image()));

            self::assertInstanceOf(NewsletterStruct::class, $slot->getData());
            self::assertNull($slot->getData()->getMedia());
            self::assertSame('#123456', $slot->getData()->getBackgroundColor());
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
