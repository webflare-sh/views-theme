<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Subscriber;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Event\CheckoutOrderPlacedEvent;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Subscriber\CheckoutOrderPlacedSubscriber;

final class CheckoutOrderPlacedSubscriberTest extends TestCase
{
    private string $timezone;
    private \DateTimeImmutable $today;
    private CheckoutOrderPlacedEvent $event;
    private EntityRepository&MockObject $orders;

    protected function setUp(): void
    {
        // Keep the subscriber and the fixture on the same calendar day across midnight.
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set(gmdate('G') === '23' ? 'Asia/Tokyo' : 'UTC');
        $this->today = new \DateTimeImmutable('today');

        $channel = $this->createStub(SalesChannelContext::class);
        $channel->method('getSalesChannelId')->willReturn(Uuid::randomHex());
        $channel->method('getContext')->willReturn(Context::createDefaultContext());
        $order = new OrderEntity();
        $order->setId(Uuid::randomHex());
        $this->event = new CheckoutOrderPlacedEvent($channel, $order);
        $this->orders = $this->createMock(EntityRepository::class);
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    public function testSubscribesToOrderPlaced(): void
    {
        self::assertSame(
            [CheckoutOrderPlacedEvent::class => 'onOrderPlaced'],
            CheckoutOrderPlacedSubscriber::getSubscribedEvents(),
        );
    }

    public function testDisabledFeatureIgnoresValidDate(): void
    {
        $this->orders->expects(self::never())->method('upsert');
        $this->placeOrder($this->requestsWithDate($this->today->format('Y-m-d')), active: false);
    }

    public function testMissingRequestDoesNotWrite(): void
    {
        $this->orders->expects(self::never())->method('upsert');
        $this->placeOrder(new RequestStack());
    }

    public function testFallsBackToCurrentRequestWithoutMainRequest(): void
    {
        $date = $this->today->format('Y-m-d');
        $requests = $this->createStub(RequestStack::class);
        $requests->method('getMainRequest')->willReturn(null);
        $requests->method('getCurrentRequest')->willReturn(new Request([], ['viewsThemeDeliveryDate' => $date]));

        $this->expectDate($date);
        $this->placeOrder($requests);
    }

    public function testMainRequestTakesPrecedenceOverSubrequest(): void
    {
        $date = $this->today->format('Y-m-d');
        $requests = $this->requestsWithDate($date);
        $requests->push(new Request());

        $this->expectDate($date);
        $this->placeOrder($requests);
    }

    public static function invalidInputs(): iterable
    {
        $today = new \DateTimeImmutable('today');

        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'whitespace' => [" \t "];
        yield 'integer' => [42];
        yield 'array' => [['unexpected']];
        yield 'invalid month and day' => [$today->format('Y-13-45')];
        yield 'invalid February day' => [$today->format('Y-02-30')];
        yield 'unparseable' => ['not-a-date'];
        yield 'wrong separator' => [$today->format('Y/m/d')];
        yield 'trailing garbage' => [$today->format('Y-m-d') . 'abc'];
        yield 'embedded null byte' => [$today->format('Y-m-') . "\0" . $today->format('d')];
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidInputDoesNotWrite(mixed $value): void
    {
        $this->orders->expects(self::never())->method('upsert');
        $this->placeOrder($this->requestsWithDate($value));
    }

    public function testRejectsOverflowEvenWhenNormalizedDateIsInRange(): void
    {
        $dayZero = $this->today->modify('first day of next month')->format('Y-m-00');

        $this->orders->expects(self::never())->method('upsert');
        $this->placeOrder($this->requestsWithDate($dayZero), maxDays: 31);
    }

    public static function outsideWindow(): iterable
    {
        yield 'yesterday' => [-1, 7];
        yield 'one day beyond maximum' => [8, 7];
        yield 'one day beyond default' => [31, 0];
        yield 'negative limit uses default' => [31, -1];
    }

    #[DataProvider('outsideWindow')]
    public function testOutOfRangeDateDoesNotWrite(int $offset, int $maxDays): void
    {
        $date = $this->today->modify("$offset days")->format('Y-m-d');
        $this->orders->expects(self::never())->method('upsert');
        $this->placeOrder($this->requestsWithDate($date), maxDays: $maxDays);
    }

    public static function acceptedDates(): iterable
    {
        yield 'today with custom key' => [0, 7, 'delivery_day', 'delivery_day'];
        yield 'inclusive maximum' => [7, 7, '', 'preferred_delivery_date'];
        yield 'zero limit and blank key' => [30, 0, " \t ", 'preferred_delivery_date'];
        yield 'negative limit' => [30, -1, 'delivery_day', 'delivery_day'];
    }

    #[DataProvider('acceptedDates')]
    public function testWritesOnlyTheSelectedDate(int $offset, int $maxDays, string $key, string $expectedKey): void
    {
        $date = $this->today->modify("+$offset days")->format('Y-m-d');
        $this->expectDate($date, $expectedKey);
        $this->placeOrder($this->requestsWithDate($date), maxDays: $maxDays, key: $key);
    }

    private function requestsWithDate(mixed $date): RequestStack
    {
        return new RequestStack([new Request([], $date === null ? [] : ['viewsThemeDeliveryDate' => $date])]);
    }

    private function expectDate(string $date, string $key = 'preferred_delivery_date'): void
    {
        $this->orders->expects(self::once())->method('upsert')->with(
            self::identicalTo([['id' => $this->event->getOrderId(), 'customFields' => [$key => $date]]]),
            self::identicalTo($this->event->getContext()),
        );
    }

    private function placeOrder(RequestStack $requests, bool $active = true, int $maxDays = 7, string $key = ''): void
    {
        $channelId = $this->event->getSalesChannelId();
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnMap([
            ['ViewsTheme.config.deliveryDateActive', $channelId, $active],
            ['ViewsTheme.config.deliveryDateMaxDays', $channelId, $maxDays],
            ['ViewsTheme.config.deliveryDateCustomFieldKey', $channelId, $key],
        ]);

        (new CheckoutOrderPlacedSubscriber($requests, $config, $this->orders))->onOrderPlaced($this->event);
    }
}
