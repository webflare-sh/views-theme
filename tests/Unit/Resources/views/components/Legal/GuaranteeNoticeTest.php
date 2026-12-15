<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Legal;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
use Twig\TwigFilter;

final class GuaranteeNoticeTest extends ComponentRenderTestCase
{
    public function testModalTriggerUsesTheThemeModal(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Legal:GuaranteeNotice />',
            [],
            [
                'ViewsTheme:Legal:GuaranteeNotice' => ['Legal', 'GuaranteeNotice'],
            ],
        );

        self::assertStringContainsString('Please note', $html);
        self::assertStringContainsString('your legal guarantee rights</button>.', $html);
        self::assertStringNotContainsString('rights </button>', $html);
        self::assertStringNotContainsString('rights</button> .', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('type="button"', $html);
        self::assertStringContainsString('text-underline', $html);
        self::assertStringContainsString('link-underline-opacity-25', $html);
        self::assertStringNotContainsString('text-decoration-none', $html);
        self::assertStringContainsString('legalGuaranteeNoticeModal', $html);
        self::assertStringContainsString('aria-haspopup="dialog"', $html);
        self::assertStringNotContainsString('href="#legalGuaranteeNoticeInline"', $html);
        self::assertStringNotContainsString('data-bs-toggle', $html);
    }

    public function testInlineVariantLinksToTheInlineBlock(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Legal:GuaranteeNotice :inline="true" />',
            [],
            [
                'ViewsTheme:Legal:GuaranteeNotice' => ['Legal', 'GuaranteeNotice'],
            ],
        );

        self::assertStringContainsString('Please note', $html);
        self::assertMatchesRegularExpression('/<a[^>]*href="#legalGuaranteeNoticeInline"[^>]*>your legal guarantee rights<\/a>\./', $html);
        self::assertStringNotContainsString('data-component="ViewsTheme:Modal:Open"', $html);
    }

    public function testModalRendersTheNoticeLink(): void
    {
        $html = $this->renderModal('<twig:ViewsTheme:Legal:GuaranteeNotice:Modal />');

        self::assertStringContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertStringContainsString('Your legal guarantee rights', $html);
        self::assertStringContainsString('href="/legal-guarantee/lang-1"', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('rel="noopener"', $html);
        self::assertStringContainsString('guarantee-notice-lang-1', $html);
    }

    public function testInlineBlockRendersTheNoticeRegion(): void
    {
        $html = $this->renderModal('<twig:ViewsTheme:Legal:GuaranteeNotice:Inline />');

        self::assertStringContainsString('id="legalGuaranteeNoticeInline"', $html);
        self::assertStringContainsString('role="region"', $html);
        self::assertStringContainsString('tabindex="-1"', $html);
        self::assertStringContainsString('aria-label="Your legal guarantee rights"', $html);
        self::assertStringContainsString('href="/legal-guarantee/lang-1"', $html);
        self::assertStringContainsString('guarantee-notice-lang-1', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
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

    protected function translate(string $value, array $parameters = []): string
    {
        $snippets = [
            'checkout.confirmLegalGuaranteeNotice' => 'Please note %legalGuaranteeNoticeModalTagOpen%your legal guarantee rights%legalGuaranteeNoticeModalTagClose%.',
            'checkout.confirmLegalGuaranteeNoticeLink' => 'Your legal guarantee rights',
            'global.default.close' => 'Close',
        ];

        return strtr($snippets[$value] ?? $value, $this->stringParameters($parameters));
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, string>
     */
    private function stringParameters(array $parameters): array
    {
        $replace = [];
        foreach ($parameters as $key => $parameter) {
            if (\is_string($parameter)) {
                $replace[$key] = $parameter;
            }
        }

        return $replace;
    }

    private function renderModal(string $template): string
    {
        return $this->renderComponent($template, [], [
            'ViewsTheme:Legal:GuaranteeNotice:Modal' => ['Legal', 'GuaranteeNotice', 'Modal'],
            'ViewsTheme:Legal:GuaranteeNotice:Inline' => ['Legal', 'GuaranteeNotice', 'Inline'],
            'ViewsTheme:Modal' => ['Modal'],
            'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
            'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
            'ViewsTheme:Backdrop' => ['Backdrop'],
            'ViewsTheme:Close' => ['Close'],
        ]);
    }
}
