<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Service;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

class BuyBoxHeaderResolver
{
    public function __construct(
        private readonly EntityRepository $cmsSlotRepository,
    ) {
    }

    public function resolveShowHeader(?string $elementId, Context $context): bool
    {
        if ($elementId === null || !Uuid::isValid($elementId)) {
            return true;
        }

        $slot = $this->cmsSlotRepository->search(new Criteria([$elementId]), $context)->getEntities()->first();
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
