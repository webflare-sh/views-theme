<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Privacy;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class NoteTest extends ComponentRenderTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $config = [];

    public function testCheckboxOffUsesTheInformationWording(): void
    {
        $html = $this->renderNote('<twig:ViewsTheme:Privacy:Note />');

        self::assertStringContainsString('general.privacyNoticeInformation', $html);
        self::assertStringNotContainsString('general.privacyNoticeTextModal', $html);
        self::assertDoesNotMatchRegularExpression('/<input\b/', $html);
    }

    public function testCheckboxOnUsesTheAgreementLabel(): void
    {
        $this->config['core.loginRegistration.requireDataProtectionCheckbox'] = 1;

        $html = $this->renderNote('<twig:ViewsTheme:Privacy:Note />');

        self::assertStringContainsString('general.privacyNoticeTextModal', $html);
        self::assertStringNotContainsString('general.privacyNoticeInformation', $html);
        self::assertMatchesRegularExpression('/<input\b[^>]*type="checkbox"/', $html);
        self::assertMatchesRegularExpression('/<label\b[^>]*for="acceptedDataProtection"/', $html);
    }

    public function testExplicitSnippetIsKept(): void
    {
        $html = $this->renderNote(
            '<twig:ViewsTheme:Privacy:Note snippet="account.privacyNoticeTextModal" :requireCheckbox="false" />',
        );

        self::assertStringContainsString('account.privacyNoticeTextModal', $html);
        self::assertStringNotContainsString('general.privacyNoticeInformation', $html);
        self::assertStringNotContainsString('general.privacyNoticeTextModal', $html);
        self::assertDoesNotMatchRegularExpression('/<input\b/', $html);
    }

    public function testGuaranteeNoticeStaysHiddenWhenTheFlagsAreOff(): void
    {
        $html = $this->renderNote('<twig:ViewsTheme:Privacy:Note />');

        self::assertStringNotContainsString('checkout.confirmLegalGuaranteeNotice', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
    }

    public function testGuaranteeNoticeRendersWhenTermsAreRequiredAndBothFlagsAreOn(): void
    {
        $this->config['core.cart.showLegalGuaranteeNotice'] = true;
        $this->config['core.loginRegistration.showLegalGuaranteeNotice'] = true;

        $html = $this->renderNote('<twig:ViewsTheme:Privacy:Note />');

        self::assertStringContainsString('Please note', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertStringContainsString('general.privacyNoticeInformation', $html);
    }

    public function testGuaranteeNoticeStaysHiddenWithoutTermsOfService(): void
    {
        $this->config['core.cart.showLegalGuaranteeNotice'] = true;
        $this->config['core.loginRegistration.showLegalGuaranteeNotice'] = true;

        $html = $this->renderNote('<twig:ViewsTheme:Privacy:Note :requiresTermsOfService="false" />');

        self::assertStringNotContainsString('checkout.confirmLegalGuaranteeNotice', $html);
        self::assertStringNotContainsString('Please note', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
        self::assertStringContainsString('general.privacyNoticeInformation', $html);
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

    protected function translate(string $value, array $parameters = []): string
    {
        $snippets = [
            'checkout.confirmLegalGuaranteeNotice' => 'Please note %legalGuaranteeNoticeModalTagOpen%your legal guarantee rights%legalGuaranteeNoticeModalTagClose%.',
            'checkout.confirmLegalGuaranteeNoticeLink' => 'Your legal guarantee rights',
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

    protected function configValue(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    private function renderNote(string $template): string
    {
        return $this->renderComponent($template, [], [
            'ViewsTheme:Privacy:Note' => ['Privacy', 'Note'],
            'ViewsTheme:Legal:GuaranteeNotice' => ['Legal', 'GuaranteeNotice'],
            'ViewsTheme:Legal:GuaranteeNotice:Modal' => ['Legal', 'GuaranteeNotice', 'Modal'],
            'ViewsTheme:Modal' => ['Modal'],
            'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
            'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
            'ViewsTheme:Modal:Open' => ['Modal', 'Open'],
            'ViewsTheme:Button' => ['Button'],
            'ViewsTheme:Backdrop' => ['Backdrop'],
            'ViewsTheme:Close' => ['Close'],
        ]);
    }
}
