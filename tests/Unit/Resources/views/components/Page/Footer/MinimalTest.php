<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Page\Footer;

use Webflare\ViewsTheme\Resources\views\components\Page\Footer\Minimal;
use Webflare\ViewsTheme\Service\FooterCmsUrlResolver;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Shopware\Core\Checkout\Payment\PaymentMethodCollection;
use Shopware\Core\Checkout\Shipping\ShippingMethodCollection;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Pagelet\Footer\FooterPagelet;
use Symfony\Component\HttpFoundation\RequestStack;

final class MinimalTest extends ComponentRenderTestCase
{
    public function testNullFooterLeavesDefaults(): void
    {
        $component = $this->createComponent();
        $component->postMount([]);

        self::assertSame('#', $component->revocationUrl);
        self::assertFalse($component->showRevocation);
        self::assertSame('#', $component->shippingUrl);
    }

    public function testFooterCopiesRevocationUrlAndFlagFromResolver(): void
    {
        $component = $this->createComponent(showRevocation: true);
        $component->footer = $this->footer();
        $component->postMount([]);

        self::assertSame('generated:cms-revocation', $component->revocationUrl);
        self::assertTrue($component->showRevocation);
        self::assertSame('generated:cms-ship', $component->shippingUrl);
    }

    public function testFooterKeepsRevocationHiddenWhenTheSettingIsOff(): void
    {
        $component = $this->createComponent(showRevocation: false);
        $component->footer = $this->footer();
        $component->postMount([]);

        self::assertSame('generated:cms-revocation', $component->revocationUrl);
        self::assertFalse($component->showRevocation);
    }

    public function testRevocationButtonRendersWithTheResolvedUrl(): void
    {
        $html = $this->renderMinimal(showRevocation: true, revocationUrl: '/revocation-request');

        self::assertStringContainsString('footer.serviceRevocationRequestTextPage', $html);
        self::assertStringContainsString('href="/revocation-request"', $html);
        self::assertStringContainsString('text-center', $html);
    }

    public function testRevocationButtonIsAbsentWhenHidden(): void
    {
        $html = $this->renderMinimal(showRevocation: false, revocationUrl: '/revocation-request');

        self::assertStringNotContainsString('footer.serviceRevocationRequestTextPage', $html);
        self::assertStringNotContainsString('/revocation-request', $html);
    }

    protected function translate(string $value, array $parameters = []): string
    {
        $snippets = [
            'footer.serviceRevocationRequestTextPage' => '<a href="%url%">footer.serviceRevocationRequestTextPage</a>',
        ];

        return strtr($snippets[$value] ?? $value, $parameters);
    }

    private function renderMinimal(bool $showRevocation, string $revocationUrl): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Page:Footer:Minimal :footer="footer" :showRevocation="showRevocation" :revocationUrl="revocationUrl" :cva="{}" shippingUrl="#" brand="Brand" />',
            [
                'footer' => ['serviceMenu' => []],
                'showRevocation' => $showRevocation,
                'revocationUrl' => $revocationUrl,
                'context' => [
                    'salesChannel' => ['translated' => ['name' => 'Shop']],
                    'taxState' => 'gross',
                ],
            ],
            [
                'ViewsTheme:Page:Footer:Services' => 'stub/services.html.twig',
                'ViewsTheme:Page:Footer:Bottom' => 'stub/bottom.html.twig',
                'ViewsTheme:Page:Footer:Revocation' => ['Page', 'Footer', 'Revocation'],
            ],
            [
                'stub/services.html.twig' => '',
                'stub/bottom.html.twig' => '',
            ],
            [
                'ViewsTheme:Page:Footer:Minimal' => [
                    'class' => Minimal::class,
                    'template' => ['Page', 'Footer', 'Minimal'],
                    'factory' => fn (): Minimal => $this->createComponent(),
                ],
            ],
        );
    }

    private function createComponent(bool $showRevocation = false): Minimal
    {
        $seo = $this->createStub(SeoUrlPlaceholderHandlerInterface::class);
        $seo->method('generate')->willReturnCallback(
            static fn (string $name, array $params): string => 'generated:' . ($params['id'] ?? ''),
        );

        $config = $this->createStub(SystemConfigService::class);
        $config->method('getString')->willReturnMap([
            ['core.basicInformation.contactPage', null, ''],
            ['core.basicInformation.revocationRequestPage', null, 'cms-revocation'],
            ['core.basicInformation.shippingPaymentInfoPage', null, 'cms-ship'],
        ]);
        $config->method('getBool')->willReturn($showRevocation);

        return new Minimal(new FooterCmsUrlResolver(
            $seo,
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
        ));
    }

    private function footer(): FooterPagelet
    {
        return new FooterPagelet(
            null,
            new CategoryCollection(),
            new PaymentMethodCollection(),
            new ShippingMethodCollection(),
        );
    }
}
