<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Product;

use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class Box
{
    private const DEFAULT_SIZES = [
        'xs' => '500px',
        'sm' => '315px',
        'md' => '390px',
        'lg' => '350px',
        'xl' => '280px',
        'xxl' => '280px',
    ];

    public mixed $product = null;

    public bool $listed = false;

    /** @var array<string, string|int> */
    public array $list = ['item_list_id' => 'product_box', 'item_list_name' => 'Product box', 'index' => 0];

    public string $layout = 'default';

    /**
     * @var array<string, string>
     */
    public array $sizes = self::DEFAULT_SIZES;

    public bool $sharedRows = false;

    public bool $showDescription = false;

    public bool $showVariations = true;

    public bool $showPrice = true;

    public bool $showActions = true;

    public bool $priceShowPrice = true;

    public mixed $priceShowTaxNote = null;

    public ?string $referrerCategoryId = null;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    public ?string $id = null;

    public string $name = '';

    public string $brand = '';

    public float $price = 0.0;

    public string $sku = '';

    public bool $wishlistEnabled = false;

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
        if ($this->layout === '') {
            $this->layout = 'default';
        }

        $this->wishlistEnabled = (bool) $this->systemConfigService->get(
            'core.cart.wishlistEnabled',
            $this->salesChannelContextAccessor->get()?->getSalesChannelId(),
        );

        if (!$this->product instanceof SalesChannelProductEntity) {
            return;
        }

        $this->id = $this->product->getId();
        $this->name = $this->translatedName($this->product);
        $this->brand = $this->manufacturerName($this->product);
        $this->price = $this->product->getCalculatedPrice()->getUnitPrice();
        $this->sku = (string) ($this->product->getProductNumber() ?? '');
    }


    private function translatedName(SalesChannelProductEntity $product): string
    {
        $translated = $product->getTranslation('name');
        if (\is_string($translated) && $translated !== '') {
            return $translated;
        }

        return (string) ($product->getName() ?? '');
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
