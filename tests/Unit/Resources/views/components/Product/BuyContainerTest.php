<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use PHPUnit\Framework\TestCase;
use Webflare\ViewsTheme\Resources\views\components\Product\BuyContainer;

final class BuyContainerTest extends TestCase
{
    public function testHeaderIsShownWhenTheOptionIsMissing(): void
    {
        self::assertTrue(BuyContainer::showHeaderFromConfig([]));
        self::assertTrue(BuyContainer::showHeaderFromConfig(['alignment' => ['source' => 'static', 'value' => null]]));
        self::assertTrue(BuyContainer::showHeaderFromConfig(['viewsTheme' => ['source' => 'static', 'value' => []]]));
    }

    public function testHeaderFollowsTheOption(): void
    {
        self::assertTrue(BuyContainer::showHeaderFromConfig(['viewsTheme' => ['source' => 'static', 'value' => ['showProductHeader' => true]]]));
        self::assertFalse(BuyContainer::showHeaderFromConfig(['viewsTheme' => ['source' => 'static', 'value' => ['showProductHeader' => false]]]));
    }
}
