<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Media\Event\UnusedMediaSearchEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Subscriber\NewsletterMediaSubscriber;

final class NewsletterMediaSubscriberTest extends TestCase
{
    public function testProtectsOnlyCandidateIdsReferencedByNewsletterTranslations(): void
    {
        $used = Uuid::randomHex();
        $unused = Uuid::randomHex();
        $ids = [$used, $unused];
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('fetchFirstColumn')
            ->with(
                self::logicalAnd(
                    self::stringContains('cms_slot_translation'),
                    self::stringContains('cms_slot_version_id'),
                    self::stringContains('$.media.value'),
                    self::stringContains('IN (:ids)'),
                ),
                ['type' => 'views-newsletter', 'ids' => $ids],
                ['ids' => ArrayParameterType::STRING],
            )
            ->willReturn([$used]);
        $subscriber = new NewsletterMediaSubscriber($connection);
        $event = new UnusedMediaSearchEvent($ids, Context::createDefaultContext());

        $handler = NewsletterMediaSubscriber::getSubscribedEvents()[UnusedMediaSearchEvent::class];
        $subscriber->$handler($event);

        self::assertSame([$unused], $event->getUnusedIds());
    }

    public function testSkipsQueryWhenNoCandidatesRemain(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('fetchFirstColumn');

        (new NewsletterMediaSubscriber($connection))->removeUsedMedia(
            new UnusedMediaSearchEvent([], Context::createDefaultContext()),
        );
    }
}
