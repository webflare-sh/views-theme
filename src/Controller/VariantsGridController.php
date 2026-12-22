<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Controller;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\Error\Error;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItemFactoryRegistry;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Framework\Routing\RoutingException;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Framework\Routing\StorefrontRouteScope;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Webflare\ViewsTheme\Service\ComponentHtmlRenderer;
use Webflare\ViewsTheme\Service\VariantsGridLoader;

#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [StorefrontRouteScope::ID]])]
class VariantsGridController extends StorefrontController
{
    private const TEMPLATES = [
        'rowsTemplate' => '@ViewsTheme/components/VariantsGrid/Rows.html.twig',
        'paginationTemplate' => '@ViewsTheme/components/VariantsGrid/Pagination.html.twig',
    ];
    private const MAX_ROWS = 200;
    private const MAX_QUANTITY = 10000;

    public function __construct(
        private readonly CartService $cartService,
        private readonly LineItemFactoryRegistry $lineItemFactoryRegistry,
        private readonly VariantsGridLoader $variantsGridLoader,
        private readonly ComponentHtmlRenderer $renderer,
    ) {
    }

    #[Route(path: '/checkout/variants-grid/add', name: 'frontend.checkout.variants-grid.add', defaults: ['XmlHttpRequest' => true], methods: ['POST'])]
    public function addVariants(Cart $cart, RequestDataBag $requestDataBag, Request $request, SalesChannelContext $context): Response
    {
        $quantities = $this->validatedQuantities($requestDataBag->all()['lineItems'] ?? null);
        if ($quantities === null) {
            return new Response('', Response::HTTP_BAD_REQUEST);
        }

        $items = [];
        $count = 0;

        foreach ($quantities as $id => $quantity) {
            if ($quantity === 0) {
                continue;
            }

            $item = $this->lineItemFactoryRegistry->create([
                'id' => $id,
                'type' => LineItem::PRODUCT_LINE_ITEM_TYPE,
                'referencedId' => $id,
                'quantity' => $quantity,
                'stackable' => true,
                'removable' => true,
            ], $context);
            $count += $item->getQuantity();
            $items[] = $item;
        }

        if ($items === []) {
            $this->addFlash(self::DANGER, $this->trans('variantsGrid.error.noSelection'));

            return $this->createActionResponse($request);
        }

        $cart = $this->cartService->add($cart, $items, $context);

        if (!$this->traceErrors($cart)) {
            $this->addFlash(self::SUCCESS, $this->trans('checkout.addToCartSuccess', ['%count%' => $count]));
        }

        return $this->createActionResponse($request);
    }

    #[Route(path: '/checkout/variants-grid/load', name: 'frontend.checkout.variants-grid.load', defaults: ['XmlHttpRequest' => true], methods: ['GET'])]
    public function loadPage(Request $request, SalesChannelContext $context): JsonResponse
    {
        $query = $request->query->all();
        foreach (self::TEMPLATES as $parameter => $template) {
            if (\array_key_exists($parameter, $query) && $query[$parameter] !== $template) {
                return new JsonResponse([], Response::HTTP_BAD_REQUEST);
            }
        }

        $parentId = (string) $request->query->get('parentId');

        if ($parentId === '') {
            throw RoutingException::missingRequestParameter('parentId');
        }

        $variantsGrid = $this->variantsGridLoader->load($parentId, $request, $context);

        if ($variantsGrid === null) {
            return new JsonResponse(['rows' => '', 'pagination' => '', 'page' => 1, 'total' => 0]);
        }

        $pagination = $variantsGrid->getPagination();
        $selectedOptionIds = $variantsGrid->getSelectedOptionIds();

        $paginationProps = [
            'pagination' => $pagination,
            'pageParameter' => $variantsGrid->getPageParameter(),
            'query' => $selectedOptionIds === []
                ? []
                : [$variantsGrid->getOptionsParameter() => implode('|', $selectedOptionIds)],
        ];

        return new JsonResponse([
            'rows' => $this->renderer->render('ViewsTheme:VariantsGrid:Rows', [
                'variants' => $variantsGrid->getVariants(),
                'groups' => $variantsGrid->getGroups(),
            ]),
            'pagination' => $this->renderer->render('ViewsTheme:VariantsGrid:Pagination', $paginationProps),
            'page' => $pagination->getPage(),
            'total' => $pagination->getTotal(),
        ]);
    }

    /**
     * @return array<string, int>|null
     */
    private function validatedQuantities(mixed $rows): ?array
    {
        if (!\is_array($rows) || $rows === [] || \count($rows) > self::MAX_ROWS) {
            return null;
        }

        $quantities = [];
        foreach ($rows as $row) {
            if (!\is_array($row) || ($row['type'] ?? null) !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                return null;
            }

            $id = $row['id'] ?? null;
            if (!\is_string($id) || !Uuid::isValid($id) || ($row['referencedId'] ?? null) !== $id || isset($quantities[$id])) {
                return null;
            }

            $quantity = $row['quantity'] ?? null;
            if (\is_string($quantity) && preg_match('/^(0|[1-9][0-9]*)$/D', $quantity)) {
                $quantity = (int) $quantity;
            }
            if (!\is_int($quantity) || $quantity < 0 || $quantity > self::MAX_QUANTITY) {
                return null;
            }

            $quantities[$id] = $quantity;
        }

        return $quantities;
    }

    private function traceErrors(Cart $cart): bool
    {
        if ($cart->getErrors()->count() <= 0) {
            return false;
        }

        $this->addCartErrors($cart, fn (Error $error) => $error->isPersistent());

        return true;
    }
}
