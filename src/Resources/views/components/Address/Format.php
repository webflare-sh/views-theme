<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Address;

use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\System\Country\Aggregate\CountryState\CountryStateEntity;
use Shopware\Core\System\Country\CountryDefinition;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\Salutation\SalutationEntity;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class Format
{
    private const CONCAT_SYMBOLS = ['-', '~'];

    private const SPACELESS_SYMBOLS = [',', '.'];

    private const SYMBOLS = [
        'symbol/comma' => ',',
        'symbol/dash' => '-',
        'symbol/tilde' => '~',
    ];

    private const BLOCK_NAMES = [
        'address/salutation' => 'salutation',
        'address/title' => 'title',
        'address/first_name' => 'firstName',
        'address/last_name' => 'lastName',
        'address/company' => 'company',
        'address/department' => 'department',
        'address/street' => 'street',
        'address/zipcode' => 'zipcode',
        'address/city' => 'city',
        'address/country_state' => 'countryState',
        'address/country' => 'country',
        'address/phone_number' => 'phone',
    ];

    public CustomerAddressEntity|OrderAddressEntity|null $address = null;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    /**
     * @var list<list<array{
     *     key: string,
     *     block: string,
     *     value: string,
     *     prefix: string,
     *     suffix: string,
     *     additionalLine1?: string,
     *     additionalLine2?: string,
     * }>>
     */
    public array $lines = [];

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $this->lines = [];

        if ($this->address === null) {
            return;
        }

        $format = $this->resolveFormat($this->address->getCountry());

        foreach ($format as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $segments = $this->formatLine($this->address, $row);
            if ($segments !== []) {
                $this->lines[] = $segments;
            }
        }
    }

    /**
     * @return list<mixed>
     */
    private function resolveFormat(?CountryEntity $country): array
    {
        if ($country instanceof CountryEntity) {
            $translated = $country->getTranslation('addressFormat');
            if ($this->isValidFormat($translated)) {
                return $translated;
            }

            try {
                $raw = $country->getAddressFormat();
                if ($this->isValidFormat($raw)) {
                    return $raw;
                }
            } catch (\Error) {
                // CountryEntity::$addressFormat may be uninitialized when constructed manually.
            }
        }

        return CountryDefinition::DEFAULT_ADDRESS_FORMAT;
    }

    /**
     * @phpstan-assert-if-true non-empty-list<mixed> $format
     */
    private function isValidFormat(mixed $format): bool
    {
        return \is_array($format) && $format !== [] && array_is_list($format);
    }

    /**
     * @param array<mixed> $row
     *
     * @return list<array{
     *     key: string,
     *     block: string,
     *     value: string,
     *     prefix: string,
     *     suffix: string,
     *     additionalLine1?: string,
     *     additionalLine2?: string,
     * }>
     */
    private function formatLine(CustomerAddressEntity|OrderAddressEntity $address, array $row): array
    {
        $entries = [];
        $keys = array_values($row);
        $lastIndex = \count($keys) - 1;

        foreach ($keys as $index => $key) {
            $isLast = $index === $lastIndex;
            $resolved = \is_string($key) ? $this->resolveKey($address, $key) : null;
            $raw = $resolved['rendered'] ?? '';

            if ($raw !== '' && !($isLast && \in_array($raw, self::CONCAT_SYMBOLS, true))) {
                $prefix = '';
                $suffix = '';

                if ($entries !== []) {
                    $previous = $entries[\count($entries) - 1]['rendered'];
                    if ($previous !== '') {
                        if (\in_array($raw, self::SPACELESS_SYMBOLS, true)) {
                            $lastChar = mb_substr($previous, -1);
                            if (!\in_array($lastChar, self::SPACELESS_SYMBOLS, true)) {
                                $suffix = ' ';
                            }
                        } else {
                            $prefix = ' ';
                        }
                    }
                }

                // Core quirk: slice(-1) keeps only the last element when the line starts with a concat symbol.
                if ($entries !== [] && \in_array(trim($entries[0]['rendered']), self::CONCAT_SYMBOLS, true)) {
                    $entries = \array_slice($entries, -1);
                }

                $segment = $resolved['segment'];
                $segment['prefix'] = $prefix;
                $segment['suffix'] = $suffix;

                $entries[] = [
                    'segment' => $segment,
                    'rendered' => $prefix . $raw . $suffix,
                ];
            }

            if ($raw === '') {
                if ($entries !== [] && \in_array(trim($entries[\count($entries) - 1]['rendered']), self::CONCAT_SYMBOLS, true)) {
                    $entries = \array_slice($entries, 0, -1);
                }

                if ($entries !== [] && \in_array(trim($entries[0]['rendered']), self::CONCAT_SYMBOLS, true)) {
                    $entries = \array_slice($entries, -1);
                }
            }
        }

        if ($entries === []) {
            return [];
        }

        $segments = array_column($entries, 'segment');
        $segments[0]['prefix'] = '';
        $segments[\count($segments) - 1]['suffix'] = '';

        return $segments;
    }

    /**
     * @return array{
     *     segment: array{
     *         key: string,
     *         block: string,
     *         value: string,
     *         prefix: string,
     *         suffix: string,
     *         additionalLine1?: string,
     *         additionalLine2?: string,
     *     },
     *     rendered: string,
     * }|null
     */
    private function resolveKey(CustomerAddressEntity|OrderAddressEntity $address, string $key): ?array
    {
        if (isset(self::SYMBOLS[$key])) {
            $symbol = self::SYMBOLS[$key];

            return [
                'segment' => [
                    'key' => $key,
                    'block' => '',
                    'value' => $symbol,
                    'prefix' => '',
                    'suffix' => '',
                ],
                'rendered' => $symbol,
            ];
        }

        $block = self::BLOCK_NAMES[$key] ?? null;
        if ($block === null) {
            return null;
        }

        if ($key === 'address/street') {
            $street = $this->requiredText(static fn (): string => $address->getStreet());
            $line1 = $this->text($address->getAdditionalAddressLine1());
            $line2 = $this->text($address->getAdditionalAddressLine2());

            if ($street === '' && $line1 === '' && $line2 === '') {
                return null;
            }

            $rendered = $street
                . ($line1 !== '' ? "\n" . $line1 : '')
                . ($line2 !== '' ? "\n" . $line2 : '');

            return [
                'segment' => [
                    'key' => $key,
                    'block' => $block,
                    'value' => $street,
                    'prefix' => '',
                    'suffix' => '',
                    'additionalLine1' => $line1,
                    'additionalLine2' => $line2,
                ],
                'rendered' => $rendered,
            ];
        }

        $value = $this->fieldValue($address, $key);
        if ($value === '') {
            return null;
        }

        return [
            'segment' => [
                'key' => $key,
                'block' => $block,
                'value' => $value,
                'prefix' => '',
                'suffix' => '',
            ],
            'rendered' => $value,
        ];
    }

    private function fieldValue(CustomerAddressEntity|OrderAddressEntity $address, string $key): string
    {
        return match ($key) {
            'address/salutation' => $this->salutationName($address->getSalutation()),
            'address/title' => $this->text($address->getTitle()),
            'address/first_name' => $this->requiredText(static fn (): string => $address->getFirstName()),
            'address/last_name' => $this->requiredText(static fn (): string => $address->getLastName()),
            'address/company' => $this->text($address->getCompany()),
            'address/department' => $this->text($address->getDepartment()),
            'address/zipcode' => $this->text($address->getZipcode()),
            'address/city' => $this->requiredText(static fn (): string => $address->getCity()),
            'address/country_state' => $this->stateName($address->getCountryState()),
            'address/country' => $this->countryName($address->getCountry()),
            'address/phone_number' => $this->text($address->getPhoneNumber()),
            default => '',
        };
    }

    private function salutationName(?SalutationEntity $salutation): string
    {
        if (!$salutation instanceof SalutationEntity || $salutation->getSalutationKey() === 'not_specified') {
            return '';
        }

        return $this->translated($salutation, 'displayName', $salutation->getDisplayName());
    }

    private function stateName(?CountryStateEntity $state): string
    {
        if (!$state instanceof CountryStateEntity) {
            return '';
        }

        return $this->translated($state, 'name', $state->getName());
    }

    private function countryName(?CountryEntity $country): string
    {
        if (!$country instanceof CountryEntity) {
            return '';
        }

        return $this->translated($country, 'name', $country->getName());
    }

    private function translated(Entity $entity, string $field, ?string $fallback): string
    {
        $translated = $entity->getTranslation($field);
        if (\is_string($translated) && trim($translated) !== '') {
            return trim($translated);
        }

        return $this->text($fallback);
    }

    /**
     * @param callable(): string $getter
     */
    private function requiredText(callable $getter): string
    {
        try {
            return trim($getter());
        } catch (\Error) {
            return '';
        }
    }

    private function text(?string $value): string
    {
        return trim($value ?? '');
    }
}
