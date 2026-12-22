<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\Action;

use DOMDocument;
use PHPUnit\Framework\Attributes\TestWith;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class BuyParameterTest extends ComponentRenderTestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function testHiddenCartFieldsExcludeLegacyProductName(bool $showQuantity): void
    {
        $id = '0123456789abcdef0123456789abcdef';
        $product = new SalesChannelProductEntity();
        $product->setId($id);
        $product->setMinPurchase(3);
        $product->setTranslated(['name' => 'Example product']);

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:Action:BuyParameter :product="product" :showQuantity="showQuantity" />',
            ['product' => $product, 'showQuantity' => $showQuantity],
            ['ViewsTheme:Product:Action:BuyParameter' => ['Product', 'Action', 'BuyParameter']],
        );

        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html));
        $fields = [];
        foreach ($document->getElementsByTagName('input') as $input) {
            $name = $input->getAttribute('name');
            self::assertSame('hidden', $input->getAttribute('type'), $name);
            self::assertFalse($input->hasAttribute('disabled'), $name);
            self::assertArrayNotHasKey($name, $fields);
            $fields[$name] = $input->getAttribute('value');
        }

        self::assertArrayNotHasKey('product-name', $fields);
        $expected = [
            'redirectTo' => 'frontend.detail.page',
            'redirectParameters' => json_encode(['productId' => $id], JSON_THROW_ON_ERROR),
            "lineItems[$id][id]" => $id,
            "lineItems[$id][referencedId]" => $id,
            "lineItems[$id][type]" => 'product',
            "lineItems[$id][stackable]" => '1',
            "lineItems[$id][removable]" => '1',
        ];
        if (!$showQuantity) {
            $expected["lineItems[$id][quantity]"] = '3';
        }

        ksort($expected);
        ksort($fields);
        self::assertSame($expected, $fields);
    }
}
