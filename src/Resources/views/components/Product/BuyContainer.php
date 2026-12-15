<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Product;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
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

    /**
     * `null` resolves the CMS buy box option "Show product header" (`viewsTheme.showProductHeader`)
     * of the slot `elementId`, used when the buy box is re-rendered after a variant switch.
     */
    public ?bool $showHeader = null;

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
        private readonly EntityRepository $cmsSlotRepository,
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

        $this->showHeader ??= $this->resolveShowHeader();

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

    private function resolveShowHeader(): bool
    {
        if ($this->elementId === null || !Uuid::isValid($this->elementId)) {
            return true;
        }

        $context = $this->salesChannelContextAccessor->get()?->getContext() ?? Context::createDefaultContext();
        $slot = $this->cmsSlotRepository->search(new Criteria([$this->elementId]), $context)->first();
        if (!$slot instanceof CmsSlotEntity) {
            return true;
        }

        $config = $slot->getTranslation('config') ?? $slot->getConfig() ?? [];

        return self::showHeaderFromConfig(\is_array($config) ? $config : []);
    }

    /**
     * Elements saved before the option existed have no value and keep the header.
     *
     * @param array<string, mixed> $config
     */
    public static function showHeaderFromConfig(array $config): bool
    {
        $value = $config['viewsTheme']['value']['showProductHeader'] ?? null;

        return $value !== false;
    }
}
