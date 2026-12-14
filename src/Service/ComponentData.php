<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Service;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Storefront\Page\Account\Login\AccountLoginPage;
use Shopware\Storefront\Page\Account\Profile\AccountProfilePage;
use Shopware\Storefront\Page\Address\Detail\AddressDetailPage;
use Shopware\Storefront\Page\Address\Listing\AddressListingPage;
use Shopware\Storefront\Page\Checkout\Register\CheckoutRegisterPage;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;

final class ComponentData
{
    public static function get(mixed $data, string $key): mixed
    {
        if ($data instanceof ParameterBag) {
            return $data->has($key) ? $data->get($key) : null;
        }

        if ($data instanceof Entity) {
            return $data->has($key) ? $data->get($key) : null;
        }

        if (\is_array($data)) {
            return $data[$key] ?? null;
        }

        if (\is_object($data) && method_exists($data, 'get')) {
            try {
                return $data->get($key);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public static function isEmpty(mixed $data): bool
    {
        if ($data === null) {
            return true;
        }

        if ($data instanceof \Countable) {
            return $data->count() === 0;
        }

        return \is_array($data) && $data === [];
    }

    public static function isFilled(mixed $data): bool
    {
        return !self::isEmpty($data);
    }

    public static function getBoolean(mixed $data, string $key): bool
    {
        return filter_var(self::get($data, $key), \FILTER_VALIDATE_BOOLEAN);
    }

    public static function formViolations(mixed $current, ?Request $request): mixed
    {
        return $current ?? $request?->attributes->get('formViolations');
    }

    public static function inputData(mixed $formViolations, string $key): mixed
    {
        if (!\is_object($formViolations) || !method_exists($formViolations, 'getInputData')) {
            return null;
        }

        $inputData = $formViolations->getInputData();
        if (!\is_array($inputData) || !\array_key_exists($key, $inputData)) {
            return null;
        }

        return $inputData[$key];
    }

    public static function resolveViolationPath(
        mixed $formViolations,
        string $prefix,
        string $key,
        bool $prefixedName = true,
    ): string {
        $unprefixed = '/' . $key;
        if ($prefix === '') {
            return $unprefixed;
        }

        $prefixed = '/' . $prefix . '/' . $key;
        if (!$prefixedName) {
            if (self::hasViolations($formViolations, $unprefixed)) {
                return $unprefixed;
            }
            if ($prefix !== 'shippingAddress' && self::hasViolations($formViolations, $prefixed)) {
                return $prefixed;
            }

            return $unprefixed;
        }

        if (self::hasViolations($formViolations, $prefixed)) {
            return $prefixed;
        }
        if ($prefix !== 'shippingAddress' && self::hasViolations($formViolations, $unprefixed)) {
            return $unprefixed;
        }

        return $prefixed;
    }

    public static function scalar(mixed $value): ?string
    {
        if (!\is_string($value) && !is_numeric($value)) {
            return null;
        }

        $string = (string) $value;

        return $string !== '' ? $string : null;
    }

    /**
     * @return array{id: string, name: string, value: mixed, violationPath: string, autocomplete?: string}
     */
    public static function field(
        string $idPrefix,
        string $prefix,
        string $idSuffix,
        string $key,
        mixed $value,
        bool $prefixedName = true,
        ?string $autocomplete = null,
        mixed $formViolations = null,
    ): array {
        $prefixed = $prefixedName && $prefix !== '';

        $field = [
            'id' => $idPrefix . $prefix . $idSuffix,
            'name' => $prefixed ? $prefix . '[' . $key . ']' : $key,
            'value' => $value,
            'violationPath' => self::resolveViolationPath($formViolations, $prefix, $key, $prefixedName),
        ];

        if ($autocomplete !== null) {
            $field['autocomplete'] = $autocomplete;
        }

        return $field;
    }

    private static function hasViolations(mixed $formViolations, string $path): bool
    {
        if (!\is_object($formViolations) || !method_exists($formViolations, 'getViolations')) {
            return false;
        }

        $violations = $formViolations->getViolations($path);

        return $violations instanceof \Countable ? $violations->count() > 0 : !empty($violations);
    }

    public static function addressAutocompletePrefix(string $prefix): string
    {
        if ($prefix === 'shippingAddress') {
            return 'shipping ';
        }
        if ($prefix === 'billingAddress') {
            return 'billing ';
        }

        return '';
    }

    public static function pageCountries(mixed $page): mixed
    {
        return match (true) {
            $page instanceof CheckoutRegisterPage,
            $page instanceof AccountLoginPage,
            $page instanceof AddressDetailPage,
            $page instanceof AddressListingPage => $page->getCountries(),
            default => null,
        };
    }

    public static function pageSalutations(mixed $page): mixed
    {
        return match (true) {
            $page instanceof CheckoutRegisterPage,
            $page instanceof AccountLoginPage,
            $page instanceof AccountProfilePage,
            $page instanceof AddressDetailPage,
            $page instanceof AddressListingPage => $page->getSalutations(),
            default => null,
        };
    }
}
