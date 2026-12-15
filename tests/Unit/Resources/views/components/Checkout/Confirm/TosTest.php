<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Checkout\Confirm;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TosTest extends ComponentRenderTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $config = [];

    public function testNoticeOffOmitsTheGuarantee(): void
    {
        $html = $this->renderTos();

        self::assertStringNotContainsString('checkout.confirmLegalGuaranteeNotice', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeInline"', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertMatchesRegularExpression('/<input\b[^>]*name="tos"/', $html);
    }

    public function testNoticeOnRendersTheParagraphAndModal(): void
    {
        $this->config['core.cart.showLegalGuaranteeNotice'] = true;

        $html = $this->renderTos();

        self::assertStringContainsString('Please note', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeInline"', $html);
        self::assertStringNotContainsString('href="#legalGuaranteeNoticeInline"', $html);
        self::assertMatchesRegularExpression('/<input\b[^>]*name="tos"/', $html);
    }

    public function testInlineNoticeRendersTheAnchorAndSkipsTheModal(): void
    {
        $this->config['core.cart.showLegalGuaranteeNotice'] = true;
        $this->config['core.cart.showLegalGuaranteeNoticeInline'] = true;

        $html = $this->renderTos();

        self::assertStringContainsString('href="#legalGuaranteeNoticeInline"', $html);
        self::assertStringContainsString('your legal guarantee rights</a>.', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeInline"', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertStringNotContainsString('data-component="ViewsTheme:Modal:Open"', $html);
    }

    public function testInlineBlockIsMountedBelowTheLineItems(): void
    {
        $confirm = (string) file_get_contents(\dirname(__DIR__, 7) . '/src/Resources/views/storefront/page/checkout/confirm/index.html.twig');
        $tos = (string) file_get_contents(\dirname(__DIR__, 7) . '/src/Resources/views/components/Checkout/Confirm/Tos.html.twig');

        self::assertStringContainsString('<twig:ViewsTheme:Legal:GuaranteeNotice:Inline />', $confirm);
        self::assertStringNotContainsString('Legal:GuaranteeNotice:Inline', $tos);

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Checkout:Confirm :page="page"><twig:block name="legal_guarantee_inline">INLINE-MARKER</twig:block></twig:ViewsTheme:Checkout:Confirm>',
            ['page' => ['cart' => null]],
            [
                'ViewsTheme:Checkout:Confirm' => ['Checkout', 'Confirm'],
                'ViewsTheme:Checkout:Confirm:Main' => ['Checkout', 'Confirm', 'Main'],
                'ViewsTheme:Cart:Flashes' => 'stub/empty.html.twig',
                'ViewsTheme:Checkout:Confirm:Title' => 'stub/empty.html.twig',
                'ViewsTheme:Checkout:Aside' => 'stub/empty.html.twig',
                'ViewsTheme:Checkout:Addresses' => 'stub/empty.html.twig',
                'ViewsTheme:Checkout:Methods' => 'stub/empty.html.twig',
                'ViewsTheme:LineItems:Table' => 'stub/items.html.twig',
            ],
            [
                'stub/empty.html.twig' => '',
                'stub/items.html.twig' => '<div class="items-marker"></div>',
            ],
        );

        self::assertMatchesRegularExpression('/items-marker.*INLINE-MARKER/s', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction(
            'path',
            static fn (string $route, array $parameters = []): string => '/route/' . $route,
        ));
        $twig->addFilter(new TwigFilter(
            'sw_legal_guarantee_notice',
            static fn (string $languageId): string => 'guarantee-notice-' . $languageId,
            ['is_safe' => ['html']],
        ));
        $twig->addFilter(new TwigFilter(
            'sw_legal_guarantee_notice_link',
            static fn (string $languageId): string => '/legal-guarantee/' . $languageId,
        ));
        $twig->addGlobal('context', ['languageId' => 'lang-1']);
    }

    protected function configValue(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    protected function translate(string $value, array $parameters = []): string
    {
        $snippets = [
            'checkout.confirmLegalGuaranteeNotice' => 'Please note %legalGuaranteeNoticeModalTagOpen%your legal guarantee rights%legalGuaranteeNoticeModalTagClose%.',
            'checkout.confirmLegalGuaranteeNoticeLink' => 'Your legal guarantee rights',
            'checkout.confirmTermsHeader' => 'Terms and conditions',
            'global.default.close' => 'Close',
        ];
        $replace = [];
        foreach ($parameters as $key => $parameter) {
            if (\is_string($parameter)) {
                $replace[$key] = $parameter;
            }
        }

        return strtr($snippets[$value] ?? $value, $replace);
    }

    private function renderTos(): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Checkout:Confirm:Tos />',
            [],
            [
                'ViewsTheme:Checkout:Confirm:Tos' => ['Checkout', 'Confirm', 'Tos'],
                'ViewsTheme:Form:Checkbox' => ['Form', 'Checkbox'],
                'ViewsTheme:Legal:GuaranteeNotice' => ['Legal', 'GuaranteeNotice'],
                'ViewsTheme:Legal:GuaranteeNotice:Inline' => ['Legal', 'GuaranteeNotice', 'Inline'],
                'ViewsTheme:Legal:GuaranteeNotice:Modal' => ['Legal', 'GuaranteeNotice', 'Modal'],
                'ViewsTheme:Modal' => ['Modal'],
                'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
                'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
                'ViewsTheme:Modal:Open' => ['Modal', 'Open'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Backdrop' => ['Backdrop'],
                'ViewsTheme:Close' => ['Close'],
            ],
        );
    }
}
