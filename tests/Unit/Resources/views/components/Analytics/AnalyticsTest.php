<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Analytics;

use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelAnalytics\SalesChannelAnalyticsEntity;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class AnalyticsTest extends ComponentRenderTestCase
{
    public function testHeadComponentContainsOnlyInertJsonAndTypedOptions(): void
    {
        $analytics = new SalesChannelAnalyticsEntity();
        $analytics->setActive(true);
        $analytics->setTrackingId('  G-TEST ');
        $analytics->setAnonymizeIp(false);
        $analytics->setTrackOrders(true);
        $analytics->setEnhancedConversions(true);
        $analytics->setTrackOffcanvasCart(false);

        $term = 'Tea </script><script>unexpected()</script>';
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Analytics :analytics="analytics" :page="page" route="frontend.search.page" />',
            ['analytics' => $analytics, 'page' => ['searchTerm' => $term]],
            ['ViewsTheme:Analytics' => ['Analytics']],
        );

        self::assertStringContainsString('type="application/json"', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Analytics"', $html);
        self::assertSame(1, substr_count($html, '<script'));
        self::assertSame(1, substr_count($html, '</script>'));
        self::assertSame(1, preg_match('~<script[^>]*>(.*?)</script>~s', $html, $matches));
        self::assertSame([
            'active' => true,
            'trackingId' => 'G-TEST',
            'anonymizeIp' => false,
            'trackOrders' => true,
            'enhancedConversions' => true,
            'trackOffcanvasCart' => false,
            'views' => [['name' => 'view_search_results', 'parameters' => ['search_term' => $term]]],
        ], json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR));
    }
}
