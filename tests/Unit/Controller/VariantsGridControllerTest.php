<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItemFactoryRegistry;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Content\Media\MediaUrlPlaceholderHandlerInterface;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Content\Property\PropertyGroupCollection;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Webflare\ViewsTheme\Controller\VariantsGridController;
use Webflare\ViewsTheme\Service\ComponentHtmlRenderer;
use Webflare\ViewsTheme\Service\VariantsGridLoader;
use Webflare\ViewsTheme\Struct\VariantsGrid;
use Webflare\ViewsTheme\Struct\VariantsGridPagination;

final class VariantsGridControllerTest extends TestCase
{
    private const PRODUCT = '0123456789abcdef0123456789abcdef';
    private const OTHER = 'abcdef0123456789abcdef0123456789';
    private const ROW = [
        'id' => self::PRODUCT,
        'type' => 'product',
        'referencedId' => self::PRODUCT,
        'quantity' => '1',
    ];

    private CartService&MockObject $cartService;
    private LineItemFactoryRegistry&MockObject $factory;
    private VariantsGridLoader&MockObject $loader;
    private ComponentRendererInterface&MockObject $components;
    private SalesChannelContext $context;
    private VariantsGridController&MockObject $controller;

    protected function setUp(): void
    {
        $this->cartService = $this->createMock(CartService::class);
        $this->factory = $this->createMock(LineItemFactoryRegistry::class);
        $this->loader = $this->createMock(VariantsGridLoader::class);
        $this->components = $this->createMock(ComponentRendererInterface::class);
        $this->context = $this->createStub(SalesChannelContext::class);
        $renderer = new ComponentHtmlRenderer(
            $this->components,
            new RequestStack(),
            $this->createStub(MediaUrlPlaceholderHandlerInterface::class),
            $this->createStub(SeoUrlPlaceholderHandlerInterface::class),
        );
        $this->controller = $this->getMockBuilder(VariantsGridController::class)
            ->setConstructorArgs([$this->cartService, $this->factory, $this->loader, $renderer])
            ->onlyMethods(['trans', 'addFlash'])
            ->getMock();
    }

    public function testLoadRendersOnlyGridComponentsWithFilterAndPageState(): void
    {
        $variants = new SalesChannelProductCollection();
        $groups = new PropertyGroupCollection();
        $pagination = new VariantsGridPagination(2, 10, 14);
        $request = new Request([
            'parentId' => self::PRODUCT,
            'rowsTemplate' => '@ViewsTheme/components/VariantsGrid/Rows.html.twig',
            'paginationTemplate' => '@ViewsTheme/components/VariantsGrid/Pagination.html.twig',
        ]);
        $this->loader->expects(self::once())->method('load')
            ->with(self::PRODUCT, $request, $this->context)
            ->willReturn(new VariantsGrid(
                $variants, $groups, $pagination, self::PRODUCT, ['red', 'm'], 'variantsPage', 'variantsOptions',
            ));
        $this->components->expects(self::exactly(2))->method('createAndRender')->willReturnMap([
            ['ViewsTheme:VariantsGrid:Rows', ['variants' => $variants, 'groups' => $groups], '<tr></tr>'],
            ['ViewsTheme:VariantsGrid:Pagination', [
                'pagination' => $pagination,
                'pageParameter' => 'variantsPage',
                'query' => ['variantsOptions' => 'red|m'],
            ], '<nav></nav>'],
        ]);

        $response = $this->controller->loadPage($request, $this->context);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            'rows' => '<tr></tr>',
            'pagination' => '<nav></nav>',
            'page' => 2,
            'total' => 14,
        ], json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }

    public function testLoadWithoutTemplateParametersKeepsEmptyResultShape(): void
    {
        $this->loader->method('load')->willReturn(null);
        $this->components->expects(self::never())->method('createAndRender');

        $response = $this->controller->loadPage(new Request(['parentId' => self::PRODUCT]), $this->context);

        self::assertSame([
            'rows' => '', 'pagination' => '', 'page' => 1, 'total' => 0,
        ], json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }

    public static function invalidTemplates(): iterable
    {
        yield 'other component' => ['rowsTemplate', '@ViewsTheme/components/Alert.html.twig'];
        yield 'other namespace' => ['paginationTemplate', '@Storefront/storefront/base.html.twig'];
        yield 'traversal' => ['rowsTemplate', '@ViewsTheme/components/VariantsGrid/../Alert.html.twig'];
        yield 'wrong slot' => ['rowsTemplate', '@ViewsTheme/components/VariantsGrid/Pagination.html.twig'];
        yield 'empty' => ['paginationTemplate', ''];
        yield 'nested' => ['rowsTemplate', ['template']];
    }

    #[DataProvider('invalidTemplates')]
    public function testRejectsUnexpectedTemplatesBeforeLoading(string $parameter, mixed $template): void
    {
        $this->loader->expects(self::never())->method('load');
        $this->components->expects(self::never())->method('createAndRender');
        $request = new Request(['parentId' => self::PRODUCT, $parameter => $template]);

        self::assertSame(Response::HTTP_BAD_REQUEST, $this->controller->loadPage($request, $this->context)->getStatusCode());
    }

    public function testAddsOnlySelectedProductsWithServerControlledFields(): void
    {
        $cart = new Cart('cart');
        $unselected = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
        $first = new LineItem(self::PRODUCT, 'product', self::PRODUCT, 10000);
        $second = new LineItem(self::OTHER, 'product', self::OTHER, 1);
        $otherRow = array_replace(self::ROW, ['id' => self::OTHER, 'referencedId' => self::OTHER, 'quantity' => 1]);
        $rows = new RequestDataBag([
            self::PRODUCT => ['quantity' => '10000', 'stackable' => '1', 'removable' => '1', 'payload' => ['extra']] + self::ROW,
            $unselected => ['id' => $unselected, 'referencedId' => $unselected, 'quantity' => '0'] + self::ROW,
            self::OTHER => $otherRow,
        ]);
        $flags = ['stackable' => true, 'removable' => true];
        $this->factory->expects(self::exactly(2))->method('create')->willReturnMap([
            [array_replace(self::ROW, ['quantity' => 10000], $flags), $this->context, $first],
            [$otherRow + $flags, $this->context, $second],
        ]);
        $this->cartService->expects(self::once())->method('add')->with($cart, [$first, $second], $this->context)->willReturn($cart);

        $response = $this->controller->addVariants($cart, new RequestDataBag(['lineItems' => $rows]), new Request(), $this->context);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testUnselectedFormKeepsNoSelectionFeedback(): void
    {
        $this->factory->expects(self::never())->method('create');
        $this->cartService->expects(self::never())->method('add');
        $this->controller->expects(self::once())->method('trans')->with('variantsGrid.error.noSelection')->willReturn('Empty');
        $this->controller->expects(self::once())->method('addFlash')->with('danger', 'Empty');
        $bag = new RequestDataBag(['lineItems' => [['quantity' => '0'] + self::ROW]]);

        $this->controller->addVariants(new Cart('cart'), $bag, new Request(), $this->context);
    }

    public static function malformedItems(): iterable
    {
        yield 'missing collection' => [[]];
        yield 'scalar collection' => [['lineItems' => 'product']];
        yield 'empty collection' => [['lineItems' => []]];
        yield 'scalar after valid row' => [['lineItems' => [self::ROW, 'product']]];
        yield 'duplicate product' => [['lineItems' => [self::ROW, self::ROW]]];
        yield 'mismatched product' => [['lineItems' => [['referencedId' => self::OTHER] + self::ROW]]];
        yield 'invalid UUID' => [['lineItems' => [['id' => 'bad', 'referencedId' => 'bad'] + self::ROW]]];
        yield 'nested ID' => [['lineItems' => [['id' => [self::PRODUCT]] + self::ROW]]];
        yield 'wrong type' => [['lineItems' => [['type' => 'promotion'] + self::ROW]]];
        foreach (array_keys(self::ROW) as $field) {
            yield "missing $field" => [['lineItems' => [array_diff_key(self::ROW, [$field => true])]]];
        }
        foreach ([-1, 10001, '10001', '1.0', '1e2', '1x', '', true, 1.0, [1]] as $index => $quantity) {
            yield "invalid quantity $index" => [['lineItems' => [['quantity' => $quantity] + self::ROW]]];
        }
        $rows = [];
        for ($i = 1; $i <= 201; ++$i) {
            $id = sprintf('%032x', $i);
            $rows[] = ['id' => $id, 'referencedId' => $id] + self::ROW;
        }
        yield 'too many rows' => [['lineItems' => $rows]];
    }

    #[DataProvider('malformedItems')]
    public function testMalformedItemsDoNotReachFactoryOrCart(array $parameters): void
    {
        $this->factory->expects(self::never())->method('create');
        $this->cartService->expects(self::never())->method('add');

        $response = $this->controller->addVariants(
            new Cart('cart'), new RequestDataBag($parameters), new Request(), $this->context,
        );

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }
}
