<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Twig;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItem\LineItemCollection;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;

final class AnalyticsExtension extends AbstractExtension
{
    public function __construct(private readonly SalesChannelContextAccessor $context)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('vi_analytics_product', $this->product(...)),
            new TwigFunction('vi_analytics_listing', $this->listing(...)),
            new TwigFunction('vi_analytics_cart', $this->cart(...)),
            new TwigFunction('vi_analytics_page', $this->page(...)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function product(mixed $product, ?iterable $breadcrumb = null): array
    {
        $id = self::field($product, 'id');
        $sku = trim((string) self::field($product, 'productNumber'));
        if (!$id && $sku === '') {
            return [];
        }

        return [
            '_productId' => $id,
            '_parentId' => self::field($product, 'parentId'),
            'item_id' => $sku !== '' ? $sku : $id,
            'item_name' => self::name($product),
            'item_brand' => self::name(self::field($product, 'manufacturer')),
            'item_variant' => self::variant(self::field($product, 'variation')),
            'price' => (float) self::field(self::field($product, 'calculatedPrice'), 'unitPrice'),
            'quantity' => 1,
        ] + self::categories($breadcrumb, $product);
    }

    /**
     * @return array<string, mixed>
     */
    public function listing(
        mixed $searchResult,
        ?string $listId = null,
        ?string $listName = null,
        ?iterable $breadcrumb = null,
        ?string $searchTerm = null,
    ): array {
        $list = [
            'item_list_id' => $listId ?: 'category',
            'item_list_name' => $listName ?: 'Category',
        ];
        $offset = self::field(self::field($searchResult, 'criteria'), 'offset');
        if ($offset === null) {
            $page = (int) self::field($searchResult, 'page');
            $offset = max(0, $page - 1) * (int) self::field($searchResult, 'limit');
        }

        $items = [];
        $products = self::field($searchResult, 'entities') ?? $searchResult;
        foreach (is_iterable($products) ? $products : [] as $product) {
            $item = $this->product($product, $breadcrumb);
            if ($item !== []) {
                $items[] = $item + $list + ['index' => $offset + \count($items)];
            }
        }

        $parameters = $list + [
            'currency' => $this->currency(),
            'value' => array_sum(array_column($items, 'price')),
            'items' => $items,
        ];
        $searchTerm = trim((string) $searchTerm);
        if ($searchTerm !== '') {
            $parameters['search_term'] = $searchTerm;
        }

        return $parameters;
    }

    /**
     * @return array<string, mixed>
     */
    public function cart(mixed $cartOrOrder): array
    {
        $items = [];
        $coupons = [];
        foreach (self::field($cartOrOrder, 'lineItems') ?? [] as $line) {
            $payload = self::field($line, 'payload') ?? [];
            if (!self::field($line, 'good')) {
                $code = trim((string) ($payload['code'] ?? ''));
                if ($code !== '') {
                    $coupons[$code] = $code;
                }
                continue;
            }

            $id = self::field($line, 'id');
            $productId = self::field($line, 'productId') ?? self::field($line, 'referencedId') ?? $id;
            $sku = trim((string) ($payload['productNumber'] ?? ''));
            $categories = $payload['categoryNames'] ?? [];
            $unitPrice = self::field(self::field($line, 'price'), 'unitPrice') ?? self::field($line, 'unitPrice');
            $items[] = [
                '_id' => $id,
                '_productId' => $productId,
                'item_id' => $sku !== '' ? $sku : $productId,
                'item_name' => (string) self::field($line, 'label'),
                'item_brand' => $payload['manufacturerName'] ?? '',
                'item_variant' => self::variant($payload['options'] ?? []),
                'price' => (float) $unitPrice,
                'quantity' => (int) self::field($line, 'quantity'),
            ] + self::categories(is_iterable($categories) ? $categories : [], self::field($line, 'product'));
        }

        $price = self::field($cartOrOrder, 'price');

        return [
            'currency' => self::field(self::field($cartOrOrder, 'currency'), 'isoCode') ?? $this->currency(),
            'value' => (float) self::field($price, 'positionPrice'),
            'shipping' => (float) self::field(self::field($cartOrOrder, 'shippingCosts'), 'totalPrice'),
            'tax' => (float) self::field(self::field($price, 'calculatedTaxes'), 'amount'),
            'coupon' => implode(', ', $coupons),
            'items' => $items,
        ];
    }

    /**
     * @return list<array{name: string, parameters: array<string, mixed>, emailHash?: string, onSubmit?: bool}>
     */
    public function page(mixed $page, ?string $route, mixed $analytics): array
    {
        if (!$page || !self::field($analytics, 'active')) {
            return [];
        }

        switch ($route) {
            case 'frontend.detail.page':
                $item = $this->product(self::field($page, 'product'), self::field($page, 'breadcrumb'));

                return $item === [] ? [] : [['name' => 'view_item', 'parameters' => [
                    'currency' => $this->currency(),
                    'value' => $item['price'],
                    'items' => [$item],
                ]]];
            case 'frontend.search.page':
                $term = trim((string) self::field($page, 'searchTerm'));

                return $term === '' ? [] : [['name' => 'view_search_results', 'parameters' => ['search_term' => $term]]];
            case 'frontend.checkout.register.page':
            case 'frontend.checkout.confirm.page':
                return $this->checkout(self::field($page, 'cart'), $route === 'frontend.checkout.register.page');
            case 'frontend.checkout.finish.page':
                if (!self::field($analytics, 'trackOrders') || self::field($page, 'changedPayment')) {
                    return [];
                }

                return $this->purchase(self::field($page, 'order'), (bool) self::field($analytics, 'enhancedConversions'));
        }

        return [];
    }

    /**
     * @return list<array{name: string, parameters: array<string, mixed>, onSubmit?: bool}>
     */
    private function checkout(mixed $cart, bool $register): array
    {
        $context = $this->context->get();
        $parameters = $this->cart($cart);
        if ($context === null || !$parameters['items']) {
            return [];
        }
        unset($parameters['shipping'], $parameters['tax']);

        $events = [];
        if (self::needsShipping(self::field($cart, 'lineItems'))) {
            $method = $context->getShippingMethod();
            $events[] = [
                'name' => 'add_shipping_info',
                'parameters' => $parameters + ['shipping_tier' => self::name($method), '_methodId' => $method->getId()],
                'onSubmit' => $register,
            ];
        }
        if (!$register) {
            $method = $context->getPaymentMethod();
            $events[] = [
                'name' => 'add_payment_info',
                'parameters' => $parameters + ['payment_type' => self::name($method), '_methodId' => $method->getId()],
            ];
        }

        return $events;
    }

    private static function needsShipping(iterable $lines): bool
    {
        if ($lines instanceof LineItemCollection) {
            return $lines->hasLineItemWithProductType(ProductDefinition::TYPE_PHYSICAL);
        }
        foreach ($lines as $line) {
            if ((self::field($line, 'payload')[LineItem::PAYLOAD_PRODUCT_TYPE] ?? null) === ProductDefinition::TYPE_PHYSICAL) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{name: string, parameters: array<string, mixed>, emailHash?: string}>
     */
    private function purchase(mixed $order, bool $enhancedConversions): array
    {
        $number = trim((string) self::field($order, 'orderNumber'));
        if ($number === '') {
            return [];
        }

        $event = ['name' => 'purchase', 'parameters' => ['transaction_id' => $number] + $this->cart($order)];
        if ($enhancedConversions) {
            $email = mb_strtolower(trim((string) self::field(self::field($order, 'orderCustomer'), 'email')));
            $parts = explode('@', $email);
            if (\count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                if (\in_array($parts[1], ['gmail.com', 'googlemail.com'], true)) {
                    $parts[0] = str_replace('.', '', $parts[0]);
                }
                $event['emailHash'] = hash('sha256', implode('@', $parts));
            }
        }

        return [$event];
    }

    private function currency(): ?string
    {
        return $this->context->get()?->getCurrency()->getIsoCode();
    }

    /**
     * @return array<string, string>
     */
    public static function categories(?iterable $breadcrumb, mixed $product = null): array
    {
        $names = self::categoryNames($breadcrumb);
        if ($names || !$product) {
            return $names;
        }

        $seoCategory = self::field($product, 'seoCategory');
        $categories = $seoCategory ? [$seoCategory] : self::field($product, 'categories');
        foreach ($categories ?? [] as $category) {
            $path = $category instanceof CategoryEntity
                ? $category->getBreadcrumb()
                : self::field($category, 'breadcrumb') ?? self::field($category, 'translated')['breadcrumb'] ?? null;
            $names = self::categoryNames($path ?: [$category]);
            if ($names) {
                return $names;
            }
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private static function categoryNames(mixed $path): array
    {
        $result = [];
        foreach (is_iterable($path) ? $path : [] as $entry) {
            $name = \is_string($entry) ? trim($entry) : self::name($entry);
            if ($name !== '') {
                $level = \count($result) + 1;
                $result[$level === 1 ? 'item_category' : 'item_category' . $level] = $name;
                if ($level === 5) {
                    break;
                }
            }
        }

        return $result;
    }

    private static function variant(mixed $options): string
    {
        $labels = [];
        foreach (is_iterable($options) ? $options : [] as $option) {
            $label = self::field($option, 'option') ?? self::name($option);
            if (\is_string($label) && $label !== '') {
                $labels[] = $label;
            }
        }

        return implode(', ', $labels);
    }

    private static function name(mixed $entity): string
    {
        return trim((string) (self::field($entity, 'translated')['name'] ?? self::field($entity, 'name')));
    }

    private static function field(mixed $source, string $key): mixed
    {
        if (\is_array($source)) {
            return $source[$key] ?? null;
        }
        // A partial DAL entity can have a getter but an uninitialized typed field.
        if ($source instanceof Entity && !isset($source->$key)) {
            return null;
        }
        if (\is_object($source)) {
            foreach (['get', 'is'] as $prefix) {
                $getter = $prefix . ucfirst($key);
                if (method_exists($source, $getter) && \is_callable([$source, $getter])) {
                    return $source->$getter();
                }
            }

            return $source->$key ?? null;
        }

        return null;
    }
}
