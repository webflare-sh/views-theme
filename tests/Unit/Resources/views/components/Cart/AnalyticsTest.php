<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cart;

use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class AnalyticsTest extends ComponentRenderTestCase
{
    public function testCartRequestsTheFieldsNeededForConfirmedChanges(): void
    {
        $html = $this->renderComponent('<twig:ViewsTheme:Cart />', [], ['ViewsTheme:Cart' => ['Cart']]);
        $options = $this->options($html);

        self::assertSame('EUR', $options['currency']);
        parse_str((string) parse_url($options['cartJsonUrl'], PHP_URL_QUERY), $query);
        self::assertSame(['lineItems'], $query['includes']['cart']);
        foreach (['id', 'quantity', 'referencedId', 'good', 'price', 'payload', 'label'] as $field) {
            self::assertContains($field, $query['includes']['cart_line_item']);
        }
    }

    public function testOnlyPopulatedCartOwnersReceiveTheSnapshot(): void
    {
        $page = ['cart' => [
            'currency' => ['isoCode' => 'EUR'],
            'price' => ['positionPrice' => 12],
            'lineItems' => [[
                'id' => 'line',
                'good' => true,
                'quantity' => 2,
                'label' => 'Tee',
                'price' => ['unitPrice' => 6],
                'payload' => ['productNumber' => 'SKU'],
            ]],
        ]];
        $components = [
            'ViewsTheme:Cart:Page' => ['Cart', 'Page'],
            'ViewsTheme:Cart:Drawer:Body' => ['Cart', 'Drawer', 'Body'],
        ];
        foreach (['Spinner', 'Cart:Flashes', 'Page:Title', 'LineItems:Table', 'Cart:Page:Aside', 'Cart:Items', 'Cart:Drawer:Footer'] as $child) {
            $components['ViewsTheme:' . $child] = 'stub.html.twig';
        }
        $templates = ['stub.html.twig' => '{% props cva = {} %}<div></div>'];
        foreach (['Cart:Page', 'Cart:Drawer:Body'] as $owner) {
            $html = $this->renderComponent(
                '<twig:ViewsTheme:' . $owner . ' :page="page" />',
                ['page' => $page],
                $components,
                $templates,
            );
            $cart = $this->options($html)['analytics'];
            self::assertSame(12, $cart['value']);
            self::assertSame('SKU', $cart['items'][0]['item_id']);
        }

        $shell = $this->renderComponent('<twig:ViewsTheme:Cart:Drawer:Body />', [], $components, $templates);
        self::assertNull($this->options($shell)['analytics']);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addGlobal('context', ['currency' => ['isoCode' => 'EUR']]);
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $parameters = []): string => $route));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(string $html): array
    {
        self::assertSame(1, preg_match('/data-component-options="([^"]+)"/', $html, $matches));

        return json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), true, flags: JSON_THROW_ON_ERROR);
    }
}
