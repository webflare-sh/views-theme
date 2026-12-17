<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotDefinition;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Service\BuyBoxHeaderResolver;

final class BuyBoxHeaderResolverTest extends TestCase
{
    public function testMissingOrInvalidIdSkipsLookup(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::never())->method('search');
        $resolver = new BuyBoxHeaderResolver($repository);
        $context = Context::createDefaultContext();

        foreach ([null, '', 'invalid'] as $id) {
            self::assertTrue($resolver->resolveShowHeader($id, $context));
        }
    }

    public function testMissingSlotKeepsHeader(): void
    {
        self::assertTrue($this->resolve(null));
    }

    public function testTranslatedConfigTakesPrecedence(): void
    {
        $slot = new CmsSlotEntity();
        $slot->setConfig(['viewsTheme' => ['value' => ['showProductHeader' => true]]]);
        $slot->setTranslated(['config' => ['viewsTheme' => ['value' => ['showProductHeader' => false]]]]);

        self::assertFalse($this->resolve($slot));
    }

    public function testUntranslatedSlotUsesStoredConfig(): void
    {
        $slot = new CmsSlotEntity();
        $slot->setConfig(['viewsTheme' => ['value' => ['showProductHeader' => false]]]);

        self::assertFalse($this->resolve($slot));
    }

    public function testHeaderIsShownWhenTheOptionIsMissing(): void
    {
        self::assertTrue(BuyBoxHeaderResolver::showHeaderFromConfig([]));
        self::assertTrue(BuyBoxHeaderResolver::showHeaderFromConfig(['alignment' => ['source' => 'static', 'value' => null]]));
        self::assertTrue(BuyBoxHeaderResolver::showHeaderFromConfig(['viewsTheme' => ['source' => 'static', 'value' => []]]));
    }

    public function testOnlyBooleanFalseHidesTheHeader(): void
    {
        foreach ([true, false, 0, 'false', null] as $value) {
            $config = ['viewsTheme' => ['value' => ['showProductHeader' => $value]]];
            self::assertSame($value !== false, BuyBoxHeaderResolver::showHeaderFromConfig($config));
        }
    }

    private function resolve(?CmsSlotEntity $slot): bool
    {
        $id = Uuid::randomHex();
        $slot?->setId($id);
        $slot?->setSlot('buy-box');
        $slots = new CmsSlotCollection($slot ? [$slot] : []);
        $context = Context::createDefaultContext();
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())
            ->method('search')
            ->with(self::callback(static fn (Criteria $criteria) => $criteria->getIds() === [$id]), self::identicalTo($context))
            ->willReturn(new EntitySearchResult(
                CmsSlotDefinition::ENTITY_NAME,
                $slots->count(),
                $slots,
                null,
                new Criteria([$id]),
                $context,
            ));

        return (new BuyBoxHeaderResolver($repository))->resolveShowHeader($id, $context);
    }
}
