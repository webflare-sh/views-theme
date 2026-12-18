<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Subscriber;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Event\SwitchBuyBoxVariantEvent;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Webflare\ViewsTheme\Service\BuyBoxHeaderResolver;
use Webflare\ViewsTheme\Subscriber\BuyBoxVariantSwitchSubscriber;

final class BuyBoxVariantSwitchSubscriberTest extends TestCase
{
    public function testSwitchAddsHeaderFlagToProduct(): void
    {
        $product = new SalesChannelProductEntity();
        $this->switchVariant($product, false);

        $extension = $product->getExtension('viewsTheme');
        self::assertInstanceOf(ArrayStruct::class, $extension);
        self::assertFalse($extension->get('showHeader'));
    }

    public function testSwitchUpdatesFlagInExistingExtension(): void
    {
        $product = new SalesChannelProductEntity();
        $extension = new ArrayStruct(['other' => 42, 'showHeader' => false]);
        $product->addExtension('viewsTheme', $extension);

        $this->switchVariant($product, true);

        self::assertSame($extension, $product->getExtension('viewsTheme'));
        self::assertSame(42, $extension->get('other'));
        self::assertTrue($extension->get('showHeader'));
    }

    private function switchVariant(SalesChannelProductEntity $product, bool $showHeader): void
    {
        $id = Uuid::randomHex();
        $context = Context::createDefaultContext();
        $salesChannelContext = $this->createStub(SalesChannelContext::class);
        $salesChannelContext->method('getContext')->willReturn($context);
        $resolver = $this->createMock(BuyBoxHeaderResolver::class);
        $resolver->expects(self::once())
            ->method('resolveShowHeader')
            ->with($id, self::identicalTo($context))
            ->willReturn($showHeader);

        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new BuyBoxVariantSwitchSubscriber($resolver));
        $dispatcher->dispatch(new SwitchBuyBoxVariantEvent($id, $product, null, new Request(), $salesChannelContext));
    }
}
