<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Cms;

use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Webflare\ViewsTheme\Struct\ProductGroupsTabItem;
use Webflare\ViewsTheme\Struct\ProductGroupsTabView;

#[AsTwigComponent]
class ProductGroupsTab
{
    public ?string $title = null;

    /**
     * Iterable of `ProductGroupsTabItem` entries from `element.data.tabs`.
     */
    public mixed $groups = [];

    public string $boxLayout = 'default';

    public string|int|null $itemWidth = null;

    public ?string $slotId = null;

    public ?string $skipTarget = null;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    /**
     * @var list<ProductGroupsTabView>
     */
    public array $tabs = [];

    public ?string $activeTabId = null;

    public bool $visible = false;

    public function __construct(
        private readonly SeoUrlPlaceholderHandlerInterface $seoUrlPlaceholderHandler,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $title = $this->title !== null ? trim($this->title) : '';
        $this->title = $title !== '' ? $title : null;

        $this->tabs = $this->buildTabs($this->groups);
        $this->activeTabId = $this->tabs[0]->tabId ?? null;
        $this->visible = $this->tabs !== [];
    }

    /**
     * @return list<ProductGroupsTabView>
     */
    private function buildTabs(mixed $groups): array
    {
        if (!is_iterable($groups)) {
            return [];
        }

        $prefix = $this->idPrefix();
        $tabs = [];
        $index = 0;

        foreach ($groups as $item) {
            if (!$item instanceof ProductGroupsTabItem) {
                continue;
            }

            if ($item->getProducts()->count() === 0) {
                continue;
            }

            $itemId = $this->sanitizeId($item->getId());
            if ($itemId === '') {
                $itemId = (string) $index;
            }

            $tabId = $prefix . '-' . $itemId . '-' . $index;
            $categoryId = $item->getCategoryId();
            $categoryUrl = null;

            if ($item->isShowCategoryButton() && \is_string($categoryId) && $categoryId !== '') {
                $categoryUrl = $this->seoUrlPlaceholderHandler->generate(
                    'frontend.navigation.page',
                    ['navigationId' => $categoryId],
                );
            }

            $tabs[] = new ProductGroupsTabView(
                id: $item->getId(),
                name: $item->getName(),
                products: $item->getProducts(),
                tabId: $tabId,
                panelId: $tabId . '-pane',
                categoryId: $categoryId,
                categoryUrl: $categoryUrl,
            );

            ++$index;
        }

        return $tabs;
    }

    private function idPrefix(): string
    {
        $slot = $this->slotId !== null ? $this->sanitizeId($this->slotId) : '';

        return $slot !== '' ? 'product-groups-tab-' . $slot : 'product-groups-tab';
    }

    private function sanitizeId(string $value): string
    {
        return trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $value), '-');
    }
}
