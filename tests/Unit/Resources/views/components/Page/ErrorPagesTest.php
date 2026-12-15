<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Page;

use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class ErrorPagesTest extends ComponentRenderTestCase
{
    /**
     * @var array<string, string|null>
     */
    private array $config = [];

    public function testNotFoundUsesCoreTextsAndIllustration(): void
    {
        $html = $this->renderComponent('<twig:ViewsTheme:Page:NotFound />', [], [
            'ViewsTheme:Page:NotFound' => ['Page', 'NotFound'],
            'ViewsTheme:Button' => ['Button'],
        ]);

        self::assertStringContainsString('src="/theme/assets/illustration/404_error.svg"', $html);
        self::assertStringContainsString('alt="general.404ErrorPageHeader"', $html);
        self::assertMatchesRegularExpression('/<h1[^>]*>general.404ErrorPageHeader<\/h1>/', $html);
        self::assertStringContainsString('general.404ErrorDescription', $html);
        self::assertStringContainsString('href="/route/frontend.home.page"', $html);
        self::assertStringContainsString('general.404ErrorReturn', $html);
    }

    public function testMaintenanceFallbackWithLogoAndLegalLinks(): void
    {
        $this->config = [
            'core.basicInformation.imprintPage' => 'imprint-id',
            'core.basicInformation.privacyPage' => 'privacy-id',
        ];

        $html = $this->renderMaintenance('<twig:ViewsTheme:Page:Maintenance />');

        self::assertStringContainsString('stub-logo', $html);
        self::assertStringContainsString('src="/theme/assets/illustration/maintenance_mode.svg"', $html);
        self::assertMatchesRegularExpression('/<h1[^>]*>general.maintenanceModeHeader<\/h1>/', $html);
        self::assertStringContainsString('general.maintenanceModeDescription', $html);
        self::assertStringContainsString('href="/seo/frontend.maintenance.singlepage/imprint-id"', $html);
        self::assertStringContainsString('href="/seo/frontend.maintenance.singlepage/privacy-id"', $html);
    }

    public function testMaintenanceHidesLegalLinksWithoutPages(): void
    {
        $html = $this->renderMaintenance('<twig:ViewsTheme:Page:Maintenance />');

        self::assertStringNotContainsString('general.imprintLink', $html);
        self::assertStringNotContainsString('general.privacyLink', $html);
    }

    public function testMaintenanceRendersTheCmsPageInsteadOfTheFallback(): void
    {
        $html = $this->renderMaintenance(
            '<twig:ViewsTheme:Page:Maintenance :cmsPage="{ cssClass: \'custom\' }"><twig:block name="cms">CMS CONTENT</twig:block></twig:ViewsTheme:Page:Maintenance>',
        );

        self::assertStringContainsString('CMS CONTENT', $html);
        self::assertMatchesRegularExpression('/class="cms-page custom"/', $html);
        self::assertStringNotContainsString('maintenance_mode.svg', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('asset', static fn (string $path, ?string $package = null): string => '/' . $package . '/' . $path));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/route/' . $route));
        $twig->addFunction(new TwigFunction('seoUrl', static fn (string $route, array $parameters = []): string => '/seo/' . $route . '/' . $parameters['id']));
    }

    protected function configValue(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    private function renderMaintenance(string $template): string
    {
        return $this->renderComponent($template, [], [
            'ViewsTheme:Page:Maintenance' => ['Page', 'Maintenance'],
            'ViewsTheme:Page:Logo' => 'stub/logo.html.twig',
        ], ['stub/logo.html.twig' => '<a class="stub-logo"></a>']);
    }
}
