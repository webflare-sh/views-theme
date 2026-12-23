<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Media\Event\UnusedMediaSearchEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Webflare\ViewsTheme\Cms\NewsletterCmsElementResolver;

class NewsletterMediaSubscriber implements EventSubscriberInterface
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

        $used = $this->connection->fetchFirstColumn(
            <<<'SQL'
            SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(t.config, '$.media.value'))
            FROM cms_slot_translation t
            INNER JOIN cms_slot s ON s.id = t.cms_slot_id AND s.version_id = t.cms_slot_version_id
            WHERE s.type = :type
              AND JSON_UNQUOTE(JSON_EXTRACT(t.config, '$.media.value')) IN (:ids)
            SQL,
            ['type' => NewsletterCmsElementResolver::TYPE, 'ids' => $ids],
            ['ids' => ArrayParameterType::STRING],
        );

        $event->markAsUsed($used);
    }
}
