<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Title;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;

final class TitleTest extends TestCase
{
    public function testUnprefixedNameDropsFieldAndViolationPrefixWhileKeepingIdPrefix(): void
    {
        $component = $this->createComponent();
        $component->prefix = 'billingAddress';
        $component->prefixedName = false;
        $component->data = ['title' => 'Dr.'];
        $component->postMount([]);

        self::assertTrue($component->visible);
        self::assertSame('billingAddresspersonalTitle', $component->field['id']);
        self::assertSame('title', $component->field['name']);
        self::assertSame('/title', $component->field['violationPath']);
        self::assertSame('Dr.', $component->field['value']);
    }

    public function testPrefixedNameDefaultsToTrueForShippingAddress(): void
    {
        $component = $this->createComponent();
        $component->prefix = 'shippingAddress';
        $component->data = ['title' => 'Prof.'];
        $component->postMount([]);

        self::assertSame('shippingAddresspersonalTitle', $component->field['id']);
        self::assertSame('shippingAddress[title]', $component->field['name']);
        self::assertSame('/shippingAddress/title', $component->field['violationPath']);
        self::assertSame('Prof.', $component->field['value']);
    }

    private function createComponent(): Title
    {
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => $key === 'core.loginRegistration.showTitleField',
        );

        return new Title(
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
            new RequestStack(),
        );
    }
}
