<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Media\Event\UnusedMediaSearchEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Webflare\ViewsTheme\Subscriber\CmsMediaSubscriber;

final class CmsMediaSubscriberTest extends TestCase
{
    public function testProtectsOnlyCandidateIdsReferencedByNewsletterAndFeatureItemTranslations(): void
    {
        $used = Uuid::randomHex();
        $first = Uuid::randomHex();
        $second = Uuid::randomHex();
        $unused = Uuid::randomHex();
        $ids = [$used, $first, $unused, $second];
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('iterateAssociative')
            ->with(
                self::logicalAnd(
                    self::stringContains('cms_slot_translation'),
                    self::stringContains('s.id = t.cms_slot_id AND s.version_id = t.cms_slot_version_id'),
                    self::stringContains('s.type IN (:types)'),
                ),
                ['types' => ['views-newsletter', 'views-feature-items', 'views-slider']],
                ['types' => ArrayParameterType::STRING],
            )
            ->willReturn(new \ArrayIterator([
                $this->row('views-newsletter', [
                    'media' => ['value' => $used],
                    'items' => ['value' => [['mediaId' => $unused]]],
                ]),
                $this->row('views-feature-items', [
                    'items' => ['value' => [
                        ['id' => $unused, 'mediaId' => $first],
                        ['mediaId' => $first],
                        null,
                        ['title' => $unused],
                        ['mediaId' => $second],
                        ['mediaId' => Uuid::randomHex()],
                    ]],
                    'media' => ['value' => $unused],
                ]),
                $this->row('views-other', ['media' => ['value' => $unused]]),
                $this->row('views-feature-items', ['items' => ['value' => ['mediaId' => $unused]]]),
                $this->row('views-newsletter', ['media' => ['value' => [$unused]]]),
                ['type' => 'views-newsletter', 'config' => '{'],
            ]));
        $subscriber = new CmsMediaSubscriber($connection);
        $event = new UnusedMediaSearchEvent($ids, Context::createDefaultContext());

        $handler = CmsMediaSubscriber::getSubscribedEvents()[UnusedMediaSearchEvent::class];
        $subscriber->$handler($event);

        self::assertSame([$unused], $event->getUnusedIds());
    }

    public function testProtectsOnlySliderViewportImagesIncludingIncompleteTranslatedSlides(): void
    {
        $mobile = Uuid::randomHex();
        $tablet = Uuid::randomHex();
        $desktop = Uuid::randomHex();
        $unused = Uuid::randomHex();
        $connection = $this->createMock(Connection::class);
        $connection->method('iterateAssociative')->willReturn(new \ArrayIterator([
            $this->row('views-slider', ['items' => ['value' => [
                ['id' => $unused, 'productId' => $unused, 'media' => ['mobile' => $mobile, 'other' => $unused]],
                ['media' => ['mobile' => $mobile, 'tablet' => $tablet]],
                ['media' => ['desktop' => [$unused]]],
                ['mediaId' => $unused],
                null,
            ]]]),
            $this->row('views-slider', ['items' => ['value' => [['media' => ['desktop' => $desktop]]]]]),
            $this->row('views-slider', ['items' => ['value' => ['media' => ['mobile' => $unused]]]]),
            ['type' => 'views-slider', 'config' => '{'],
        ]));
        $event = new UnusedMediaSearchEvent([$mobile, $tablet, $desktop, $unused], Context::createDefaultContext());

        (new CmsMediaSubscriber($connection))->removeUsedMedia($event);

        self::assertSame([$unused], $event->getUnusedIds());
    }

    public function testStopsReadingTranslationsAfterLastCandidateIsProtected(): void
    {
        $id = Uuid::randomHex();
        $rows = function () use ($id): \Generator {
            yield $this->row('views-slider', ['items' => ['value' => [['media' => ['tablet' => $id]]]]]);
            self::fail('All candidates already accounted for');
        };
        $connection = $this->createMock(Connection::class);
        $connection->method('iterateAssociative')->willReturn($rows());
        $event = new UnusedMediaSearchEvent([$id], Context::createDefaultContext());

        (new CmsMediaSubscriber($connection))->removeUsedMedia($event);

        self::assertSame([], $event->getUnusedIds());
    }

    public function testSkipsQueryWhenNoCandidatesRemain(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('iterateAssociative');

        (new CmsMediaSubscriber($connection))->removeUsedMedia(
            new UnusedMediaSearchEvent([], Context::createDefaultContext()),
        );
    }

    /** @param array<string, mixed> $config */
    private function row(string $type, array $config): array
    {
        return ['type' => $type, 'config' => json_encode($config, \JSON_THROW_ON_ERROR)];
    }
}
