<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Product\Box;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class Body
{
    public mixed $product = null;

    public bool $showDescription = true;

    public bool $showVariations = true;

    public bool $showManufacturer = false;

    public bool $showDelivery = false;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    public bool $showVariationsBlock = false;

    public bool $showManufacturerBlock = false;

    public bool $showDeliveryBlock = false;

    public bool $visible = false;

    /**
     * @var list<array<string, mixed>>
     */
    public array $variations = [];

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        if (!$this->product instanceof SalesChannelProductEntity) {
            $this->visible = $this->showDescription;

            return;
        }

        $variantConfig = $this->product->getVariantListingConfig();
        $displayParent = $variantConfig !== null
            && $variantConfig->getDisplayParent()
            && $this->product->getParentId() === null;

        $this->variations = $this->product->getVariation();
        $this->showVariationsBlock = !$displayParent
            && $this->variations !== []
            && $this->showVariations;

        $this->showManufacturerBlock = $this->showManufacturer
            && $this->manufacturerName($this->product) !== '';

        $this->showDeliveryBlock = $this->showDelivery;

        $this->visible = $this->showVariationsBlock
            || $this->showManufacturerBlock
            || $this->showDeliveryBlock
            || $this->showDescription;
    }

    private function manufacturerName(SalesChannelProductEntity $product): string
    {
        $manufacturer = $product->getManufacturer();
        if ($manufacturer === null) {
            return '';
        }

        $translated = $manufacturer->getTranslation('name');
        if (\is_string($translated) && $translated !== '') {
            return $translated;
        }

        return (string) ($manufacturer->getName() ?? '');
    }
}
