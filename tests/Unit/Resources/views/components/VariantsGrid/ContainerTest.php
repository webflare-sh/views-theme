<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\VariantsGrid;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\Attributes\TestWith;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Property\Aggregate\PropertyGroupOption\PropertyGroupOptionCollection;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class ContainerTest extends ComponentRenderTestCase
{
    private bool $showPreview = true;
    private bool $showProductNumber = true;

    public function testVariantKeysMatchAcrossInitialAndRefreshedRows(): void
    {
        foreach ([false, true] as $rowsOnly) {
            $grid = $this->renderGrid(rowsOnly: $rowsOnly);
            $id = $this->element($grid, '//input[@name="lineItems[variant][id]"]');
            self::assertSame('variant', $id->getAttribute('value'));
            self::assertSame('lineItems[variant][quantity]', $this->element($grid, '//input[@type="number"]')->getAttribute('name'));
        }
    }

    public function testCompactGridKeepsUnitPricesTogetherAndAllowsThreeDigitQuantities(): void
    {
        $grid = $this->renderGrid();

        $this->assertClasses($grid, '//table/parent::div', 'table-responsive');
        $this->assertClasses($grid, '//table', 'table-sm');
        $this->assertClasses($grid, '//th[normalize-space()="Unit price"]', 'variants-grid-column-price', 'text-nowrap');
        $this->assertRowClasses($grid);

        $field = $this->element($grid, '//td//input[@type="number"]');
        self::assertSame('lineItems[variant][quantity]', $field->getAttribute('name'));
        self::assertSame('0', $field->getAttribute('min'));
        self::assertSame('250', $field->getAttribute('max'));
        self::assertSame('5', $field->getAttribute('step'));
    }

    #[TestWith([false, false, 3])]
    #[TestWith([true, false, 4])]
    #[TestWith([false, true, 4])]
    #[TestWith([true, true, 5])]
    public function testOptionalColumnsMatchAcrossHeaderAndRow(bool $preview, bool $number, int $count): void
    {
        $this->showPreview = $preview;
        $this->showProductNumber = $number;
        $grid = $this->renderGrid();

        self::assertCount($count, $grid->query('//thead/tr/th'));
        self::assertCount($count, $grid->query('//tbody/tr/td'));
        foreach (['preview' => $preview, 'number' => $number] as $column => $visible) {
            self::assertCount($visible ? 2 : 0, $grid->query("//*[contains(@class, 'variants-grid-column-$column')]"));
        }
    }

    public function testUnavailableVariantHasNoQuantityField(): void
    {
        $grid = $this->renderGrid(['available' => false]);

        $this->assertClasses($grid, '//tbody/tr', 'variants-grid-row--unavailable');
        $this->assertUnavailable($grid);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testSinglePurchaseDigitalVariantCanBeSelected(bool $rowsOnly): void
    {
        $grid = $this->renderGrid([
            'type' => ProductDefinition::TYPE_DIGITAL,
            'minPurchase' => 1,
            'maxPurchase' => 1,
            'calculatedMaxPurchase' => 1,
            'purchaseSteps' => 1,
        ], $rowsOnly);

        self::assertCount(0, $grid->query('//tr[contains(@class, "variants-grid-row--unavailable")]'));
        $field = $this->element($grid, '//input[@type="number" and @name="lineItems[variant][quantity]"]');
        self::assertSame('0', $field->getAttribute('value'));
        self::assertSame('0', $field->getAttribute('min'));
        self::assertSame('1', $field->getAttribute('max'));
        self::assertSame('1', $field->getAttribute('step'));
        self::assertFalse($field->hasAttribute('disabled'));
        self::assertCount(1, $grid->query('//input[@name="lineItems[variant][referencedId]" and @value="variant"]'));
    }

    #[TestWith([false, 1, 1])]
    #[TestWith([true, 0, 1])]
    #[TestWith([true, 1, 0])]
    public function testUnavailableDigitalVariantHasNoQuantityField(bool $available, int $max, int $calculatedMax): void
    {
        $grid = $this->renderGrid([
            'type' => ProductDefinition::TYPE_DIGITAL,
            'available' => $available,
            'minPurchase' => 1,
            'maxPurchase' => $max,
            'calculatedMaxPurchase' => $calculatedMax,
            'purchaseSteps' => 1,
        ]);

        $this->assertClasses($grid, '//tbody/tr', 'variants-grid-row--unavailable');
        $this->assertUnavailable($grid);
    }

    public function testQuantityCanStartAtZeroWithStepsRelativeToMinimum(): void
    {
        $grid = $this->renderGrid(['minPurchase' => 3, 'purchaseSteps' => 2, 'calculatedMaxPurchase' => 8]);

        $field = $this->element($grid, '//input[@type="number"]');
        self::assertSame('0', $field->getAttribute('value'));
        self::assertSame('0', $field->getAttribute('min'));
        self::assertSame('7', $field->getAttribute('max'));
        self::assertSame('1', $field->getAttribute('step'));
        self::assertSame('3', $field->getAttribute('data-min-purchase'));
        self::assertSame('2', $field->getAttribute('data-purchase-steps'));
    }

    public function testMinimumAboveMaximumCannotBeSelected(): void
    {
        $this->assertUnavailable($this->renderGrid(['minPurchase' => 3, 'calculatedMaxPurchase' => 2]));
    }

    protected function configValue(string $key): mixed
    {
        return match ($key) {
            'ViewsTheme.config.variantsGridShowPreviewColumn' => $this->showPreview,
            'ViewsTheme.config.variantsGridShowProductNumberColumn' => $this->showProductNumber,
            default => parent::configValue($key),
        };
    }

    protected function translate(string $value, array $parameters = []): string
    {
        return match ($value) {
            'checkout.cartHeaderUnitPrice' => 'Unit price',
            'detail.unavailable' => 'Unavailable',
            default => parent::translate($value, $parameters),
        };
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (MediaEntity $media): ?string => $media->getUrl()));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function renderGrid(array $overrides = [], bool $rowsOnly = false): DOMXPath
    {
        $variant = $overrides + [
            'id' => 'variant',
            'productNumber' => 'V-1',
            'available' => true,
            'cover' => null,
            'options' => new PropertyGroupOptionCollection(),
            'calculatedPrice' => ['unitPrice' => 12.50],
            'calculatedMaxPurchase' => 250,
            'minPurchase' => 5,
            'purchaseSteps' => 5,
        ];

        $html = $this->renderComponent(
            $rowsOnly
                ? '<table><tbody><twig:ViewsTheme:VariantsGrid:Rows :variants="variants" :groups="groups" /></tbody></table>'
                : '<twig:ViewsTheme:VariantsGrid:Container parentId="parent" :variants="variants" :groups="groups" :pagination="pagination" :showFilter="false" />',
            [
                'variants' => [$variant],
                'groups' => [['id' => 'size', 'translated' => ['name' => 'Size']]],
                'pagination' => ['page' => 1, 'limit' => 10, 'total' => 1],
            ],
            [
                'ViewsTheme:VariantsGrid:Container' => ['VariantsGrid', 'Container'],
                'ViewsTheme:VariantsGrid:Alert' => ['VariantsGrid', 'Alert'],
                'ViewsTheme:VariantsGrid:Empty' => ['VariantsGrid', 'Empty'],
                'ViewsTheme:VariantsGrid:Pagination' => ['VariantsGrid', 'Pagination'],
                'ViewsTheme:VariantsGrid:Rows' => ['VariantsGrid', 'Rows'],
                'ViewsTheme:VariantsGrid:Column:Preview' => ['VariantsGrid', 'Column', 'Preview'],
                'ViewsTheme:VariantsGrid:Column:ProductNumber' => ['VariantsGrid', 'Column', 'ProductNumber'],
                'ViewsTheme:VariantsGrid:Column:Options' => ['VariantsGrid', 'Column', 'Options'],
                'ViewsTheme:VariantsGrid:Column:UnitPrice' => ['VariantsGrid', 'Column', 'UnitPrice'],
                'ViewsTheme:VariantsGrid:Column:Quantity' => ['VariantsGrid', 'Column', 'Quantity'],
                'ViewsTheme:QuantityInput' => ['QuantityInput'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Alert' => ['Alert'],
            ],
        );

        return $this->parse($html);
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, \LIBXML_NOERROR);

        return new DOMXPath($document);
    }

    private function element(DOMXPath $xpath, string $query): DOMElement
    {
        $nodes = $xpath->query($query);
        self::assertCount(1, $nodes, $query);
        $element = $nodes->item(0);
        self::assertInstanceOf(DOMElement::class, $element);

        return $element;
    }

    private function assertClasses(DOMXPath $xpath, string $query, string ...$classes): void
    {
        $actual = explode(' ', $this->element($xpath, $query)->getAttribute('class'));
        foreach ($classes as $class) {
            self::assertContains($class, $actual, $query);
        }
    }

    private function assertRowClasses(DOMXPath $grid): void
    {
        $this->assertClasses($grid, '//td[normalize-space()="12.50"]', 'variants-grid-column-price', 'text-nowrap');
        $this->assertClasses($grid, '//td//input[@type="number"]', 'vi-quantity-input__field', 'form-control', 'text-center', 'px-1');
        $this->assertClasses($grid, '//td/div[@data-component="ViewsTheme:QuantityInput"]', 'variants-grid-quantity-group', 'input-group-sm');
        $this->assertClasses($grid, '//td/div/button[1]', 'btn', 'vi-quantity-input__decrease');
        $this->assertClasses($grid, '//td/div/button[2]', 'btn', 'vi-quantity-input__increase');
    }

    private function assertUnavailable(DOMXPath $grid): void
    {
        self::assertCount(1, $grid->query('//tr[@aria-disabled="true" and @data-product-id="variant"]'));
        $this->assertClasses($grid, '//td/span[normalize-space()="Unavailable"]', 'variants-grid-unavailable');
        self::assertCount(0, $grid->query('//input[@type="number"]'));
        self::assertCount(0, $grid->query('//input[starts-with(@name, "lineItems[")]'));
    }
}
