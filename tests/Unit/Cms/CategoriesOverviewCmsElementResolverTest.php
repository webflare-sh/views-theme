<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Cms;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\SalesChannel\NavigationRoute;
use Shopware\Core\Content\Category\Service\AbstractCategoryUrlGenerator;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\FieldConfig;
use Shopware\Core\Content\Cms\DataResolver\FieldConfigCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Symfony\Component\HttpFoundation\Request;
use Webflare\ViewsTheme\Cms\CategoriesOverviewCmsElementResolver;
use Webflare\ViewsTheme\Struct\CategoriesOverviewStruct;

final class CategoriesOverviewCmsElementResolverTest extends TestCase
{
    public function testType(): void
    {
        $resolver = $this->createResolver();

        self::assertSame('views-categories-overview', $resolver->getType());
    }

    public function testCollectReturnsNullWhenNoValidCategoryIds(): void
    {
        $resolver = $this->createResolver();
        $slot = $this->createSlot(['not-a-uuid', '', null, 123]);

        self::assertNull($resolver->collect($slot, $this->createResolverContext()));
    }

    public function testCollectBatchesUniqueCategoryIdsWithMediaAssociation(): void
    {
        $firstId = Uuid::randomHex();
        $secondId = Uuid::randomHex();
        $slot = $this->createSlot([$firstId, 'invalid', $secondId, $firstId]);

        $collection = $this->createResolver()->collect($slot, $this->createResolverContext());

        self::assertNotNull($collection);
        $all = $collection->all();
        self::assertArrayHasKey(CategoryDefinition::class, $all);

        $criteria = $all[CategoryDefinition::class]['categories_' . $slot->getUniqueIdentifier()];
        self::assertSame([$firstId, $secondId], $criteria->getIds());
        self::assertTrue($criteria->hasAssociation('media'));
    }

    public function testEnrichPreservesOrderSkipsInactiveResolvesMediaAndUrl(): void
    {
        $firstId = Uuid::randomHex();
        $inactiveId = Uuid::randomHex();
        $secondId = Uuid::randomHex();
        $missingId = Uuid::randomHex();

        $media = new MediaEntity();
        $media->setId(Uuid::randomHex());
        $media->setUrl('https://example.test/media/cat-1.jpg');

        $first = new CategoryEntity();
        $first->setId($firstId);
        $first->setActive(true);
        $first->setName('Raw One');
        $first->setTranslated(['name' => 'Translated One', 'linkNewTab' => false]);
        $first->setMedia($media);

        $inactive = new CategoryEntity();
        $inactive->setId($inactiveId);
        $inactive->setActive(false);
        $inactive->setName('Hidden');

        $second = new CategoryEntity();
        $second->setId($secondId);
        $second->setActive(true);
        $second->setName('Fallback Two');
        $second->setLinkNewTab(true);

        $salesChannel = new SalesChannelEntity();
        $salesChannel->setId(Uuid::randomHex());

        $urlGenerator = $this->createMock(AbstractCategoryUrlGenerator::class);
        $urlGenerator->expects(self::exactly(2))
            ->method('generate')
            ->willReturnMap([
                [$first, $salesChannel, '/translated-one/'],
                [$second, $salesChannel, '/fallback-two/'],
            ]);

        $cacheTagCollector = $this->createMock(CacheTagCollector::class);
        $collectedTags = [];
        $cacheTagCollector->expects(self::exactly(2))
            ->method('addTag')
            ->willReturnCallback(static function (string ...$tags) use (&$collectedTags): void {
                array_push($collectedTags, ...$tags);
            });

        $slot = $this->createSlot([$firstId, $inactiveId, $secondId, $missingId]);
        $result = new ElementDataCollection();
        $result->add(
            'categories_' . $slot->getUniqueIdentifier(),
            new EntitySearchResult(
                CategoryDefinition::ENTITY_NAME,
                3,
                new CategoryCollection([$second, $inactive, $first]),
                null,
                new Criteria(),
                Context::createDefaultContext(),
            ),
        );

        $resolver = $this->createResolver($urlGenerator, $cacheTagCollector);
        $resolver->enrich($slot, $this->createResolverContext($salesChannel), $result);

        $struct = $slot->getData();
        self::assertInstanceOf(CategoriesOverviewStruct::class, $struct);

        $items = $struct->getCategories();
        self::assertCount(2, $items);

        self::assertSame($firstId, $items[0]->getId());
        self::assertSame('Translated One', $items[0]->getName());
        self::assertSame($media, $items[0]->getMedia());
        self::assertSame('/translated-one/', $items[0]->getUrl());
        self::assertFalse($items[0]->isLinkNewTab());

        self::assertSame($secondId, $items[1]->getId());
        self::assertSame('Fallback Two', $items[1]->getName());
        self::assertNull($items[1]->getMedia());
        self::assertSame('/fallback-two/', $items[1]->getUrl());
        self::assertTrue($items[1]->isLinkNewTab());

        self::assertSame(
            [NavigationRoute::buildName($firstId), NavigationRoute::buildName($secondId)],
            $collectedTags,
        );
    }

    public function testEnrichSetsEmptyStructWhenNoCategoriesConfigured(): void
    {
        $slot = $this->createSlot([]);
        $resolver = $this->createResolver();
        $resolver->enrich($slot, $this->createResolverContext(), new ElementDataCollection());

        $struct = $slot->getData();
        self::assertInstanceOf(CategoriesOverviewStruct::class, $struct);
        self::assertSame([], $struct->getCategories());
    }

    private function createResolver(
        ?AbstractCategoryUrlGenerator $urlGenerator = null,
        ?CacheTagCollector $cacheTagCollector = null,
    ): CategoriesOverviewCmsElementResolver {
        return new CategoriesOverviewCmsElementResolver(
            $urlGenerator ?? $this->createStub(AbstractCategoryUrlGenerator::class),
            $cacheTagCollector ?? $this->createStub(CacheTagCollector::class),
        );
    }

    /**
     * @param list<mixed> $categories
     */
    private function createSlot(array $categories): CmsSlotEntity
    {
        $slot = new CmsSlotEntity();
        $slot->setId(Uuid::randomHex());
        $slot->setUniqueIdentifier($slot->getId());
        $slot->setFieldConfig(new FieldConfigCollection([
            new FieldConfig('categories', FieldConfig::SOURCE_STATIC, $categories),
        ]));

        return $slot;
    }

    private function createResolverContext(?SalesChannelEntity $salesChannel = null): ResolverContext
    {
        $salesChannel ??= new SalesChannelEntity();
        $salesChannelContext = $this->createStub(SalesChannelContext::class);
        $salesChannelContext->method('getSalesChannel')->willReturn($salesChannel);

        return new ResolverContext($salesChannelContext, new Request());
    }
}
