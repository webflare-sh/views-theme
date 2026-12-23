<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Media\Event\UnusedMediaSearchEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Webflare\ViewsTheme\Cms\CmsMedia;
use Webflare\ViewsTheme\Cms\FeatureItemsCmsElementResolver;
use Webflare\ViewsTheme\Cms\NewsletterCmsElementResolver;

class CmsMediaSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            UnusedMediaSearchEvent::class => 'removeUsedMedia',
        ];
    }

    public function removeUsedMedia(UnusedMediaSearchEvent $event): void
    {
        $ids = $event->getUnusedIds();
        if ($ids === []) {
            return;
        }

        $candidates = array_fill_keys($ids, true);
        $rows = $this->connection->iterateAssociative(
            <<<'SQL'
            SELECT s.type, t.config
            FROM cms_slot_translation t
            INNER JOIN cms_slot s ON s.id = t.cms_slot_id AND s.version_id = t.cms_slot_version_id
            WHERE s.type IN (:types) AND t.config IS NOT NULL
            SQL,
            ['types' => [NewsletterCmsElementResolver::TYPE, FeatureItemsCmsElementResolver::TYPE]],
            ['types' => ArrayParameterType::STRING],
        );

        $used = [];
        foreach ($rows as $row) {
            $config = json_decode($row['config']);
            foreach ($this->references($row['type'], $config) as $value) {
                $id = CmsMedia::id($value);
                if ($id !== null && isset($candidates[$id])) {
                    $used[] = $id;
                    unset($candidates[$id]);
                }
            }
            if ($candidates === []) {
                break;
            }
        }

        $event->markAsUsed($used);
    }

    /** @return iterable<mixed> */
    private function references(string $type, mixed $config): iterable
    {
        if ($type === NewsletterCmsElementResolver::TYPE) {
            yield $config->media->value ?? null;
        }

        if ($type === FeatureItemsCmsElementResolver::TYPE && \is_array($config->items->value ?? null)) {
            foreach ($config->items->value as $item) {
                yield $item->mediaId ?? null;
            }
        }
    }
}
