<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Address\Input;

use Webflare\ViewsTheme\Service\ComponentData;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class Postal
{
    public mixed $data = null;

    public mixed $formViolations = null;

    public string $prefix = '';

    public string $idPrefix = '';

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    /**
     * @var list<string>
     */
    public array $order = ['city', 'zip'];

    /**
     * @var array<string, array{id: string, name: string, value: mixed, violationPath: string, autocomplete?: string}>
     */
    public array $fields = [];

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly SalesChannelContextAccessor $salesChannelContextAccessor,
        private readonly RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $salesChannelId = $this->salesChannelContextAccessor->get()?->getSalesChannelId();
        $this->formViolations = ComponentData::formViolations(
            $this->formViolations,
            $this->requestStack->getCurrentRequest(),
        );

        $arrangement = $this->systemConfigService->get('core.loginRegistration.addressInputFieldArrangement', $salesChannelId);
        if (\is_string($arrangement) && $arrangement !== '') {
            $this->order = array_values(array_filter(
                explode('-', $arrangement),
                static fn (string $part): bool => \in_array($part, ['city', 'zip'], true),
            ));
        }
        if ($this->order === []) {
            $this->order = ['city', 'zip'];
        }

        $auto = ComponentData::addressAutocompletePrefix($this->prefix);
        $zipcode = $this->prefix === 'address'
            ? (ComponentData::inputData($this->formViolations, 'zipcode') ?? ComponentData::get($this->data, 'zipcode'))
            : ComponentData::get($this->data, 'zipcode');

        $this->fields = [
            'city' => ComponentData::field($this->idPrefix, $this->prefix, 'AddressCity', 'city', ComponentData::get($this->data, 'city'), true, $auto . 'address-level2', $this->formViolations),
            'zipcode' => ComponentData::field($this->idPrefix, $this->prefix, 'AddressZipcode', 'zipcode', $zipcode, true, $auto . 'postal-code', $this->formViolations),
        ];
    }
}
