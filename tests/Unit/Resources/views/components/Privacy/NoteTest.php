<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Privacy;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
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

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction(
            'path',
            static fn (string $route, array $parameters = []): string => '/route/' . $route,
        ));
    }

    protected function configValue(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    private function renderNote(string $template): string
    {
        return $this->renderComponent($template, [], [
            'ViewsTheme:Privacy:Note' => ['Privacy', 'Note'],
        ]);
    }
}
