<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Subscriber;

use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Storefront\Event\SwitchBuyBoxVariantEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Webflare\ViewsTheme\Service\BuyBoxHeaderResolver;

final class BuyBoxVariantSwitchSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly BuyBoxHeaderResolver $buyBoxHeaderResolver,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [SwitchBuyBoxVariantEvent::class => 'onSwitchBuyBoxVariant'];
    }

    public function onSwitchBuyBoxVariant(SwitchBuyBoxVariantEvent $event): void
    {
        $showHeader = $this->buyBoxHeaderResolver->resolveShowHeader($event->getElementId(), $event->getContext());
        $product = $event->getProduct();
        $viewsTheme = $product->getExtension('viewsTheme');
        if (!$viewsTheme instanceof ArrayStruct) {
            $viewsTheme = new ArrayStruct();
            $product->addExtension('viewsTheme', $viewsTheme);
        }

        $viewsTheme->set('showHeader', $showHeader);
    }
}
