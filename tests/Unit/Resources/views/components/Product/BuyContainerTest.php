<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Product\BuyContainer;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;

final class BuyContainerTest extends TestCase
{
    public function testHeaderDefaultsToVisibleAndRespectsExplicitOverride(): void
    {
        $component = new BuyContainer(
            new SalesChannelContextAccessor(new RequestStack()),
            $this->createStub(SystemConfigService::class),
        );
        self::assertTrue($component->showHeader);

        $component->showHeader = false;
        $component->postMount([]);

        self::assertFalse($component->showHeader);
    }
}
