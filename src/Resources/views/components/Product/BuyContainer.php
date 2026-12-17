<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Product;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Struct\VariantsGrid;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class BuyContainer
{
    public mixed $product = null;

    public mixed $configuratorSettings = null;

    public int $totalReviews = 0;

    public ?string $elementId = null;

    public ?string $pageType = null;

    public mixed $variantsGrid = null;

    public bool $showHeader = true;

    public bool $showPrice = true;

    public bool $showTieredPrices = true;

    public bool $showTaxNote = true;

    public bool $showBuyForm = true;

    public bool $showActions = true;

    public bool $showReviews = true;

    public bool $showDelivery = true;

    public bool $showConfigurator = true;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    public bool $productActive = false;

    public bool $useVariantsGrid = false;

    public bool $showBuyFormBlock = false;

    public bool $showUnavailableBlock = false;

    public bool $showConfiguratorBlock = false;

    public string $rootElementClass = 'product-detail-buy';

    public bool $showProductNumber = true;

    public function __construct(
        private readonly SalesChannelContextAccessor $salesChannelContextAccessor,
        private readonly SystemConfigService $systemConfigService,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $salesChannelId = $this->salesChannelContextAccessor->get()?->getSalesChannelId();

        $variantsGridActive = (bool) $this->systemConfigService->get(
            'ViewsTheme.config.variantsGridActive',
            $salesChannelId,
        );

        $this->showProductNumber = $this->systemConfigService->get(
            'ViewsTheme.config.productDetailProductNumberActive',
            $salesChannelId,
        ) !== false;

        $this->rootElementClass = 'product-detail-buy';
        if ($this->elementId !== null && $this->elementId !== '') {
            $this->rootElementClass .= '-' . $this->elementId;
        }

        if (!$this->product instanceof SalesChannelProductEntity) {
            return;
        }

        $this->productActive = (bool) $this->product->getActive();

        $this->useVariantsGrid = $variantsGridActive && $this->variantsGrid instanceof VariantsGrid;

        $buyBlockVisible = $this->productActive
            && $this->showBuyForm
            && !$this->useVariantsGrid;
        $buyable = $this->product->getAvailable()
            && $this->product->getCalculatedMaxPurchase() > 0;

        $this->showBuyFormBlock = $buyBlockVisible && $buyable;
        $this->showUnavailableBlock = $buyBlockVisible && !$buyable;

        $this->showConfiguratorBlock = $this->showConfigurator
            && !$this->useVariantsGrid
            && $this->product->getParentId() !== null
            && \is_countable($this->configuratorSettings)
            && \count($this->configuratorSettings) > 0;
    }
}
