<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Privacy;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
use Twig\TwigFunction;

final class GuaranteeNoticeCallersTest extends ComponentRenderTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $config = [
        'core.cart.showLegalGuaranteeNotice' => true,
        'core.loginRegistration.showLegalGuaranteeNotice' => true,
    ];

    public function testNewsletterFormDoesNotShowTheGuaranteeNotice(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Newsletter:Form />',
            [],
            $this->components([
                'ViewsTheme:Newsletter:Form' => ['Newsletter', 'Form'],
                'ViewsTheme:Newsletter:Form:Messages' => 'stub/empty.html.twig',
                'ViewsTheme:Form:Input:Group' => 'stub/empty.html.twig',
            ]),
            ['stub/empty.html.twig' => ''],
        );

        self::assertStringContainsString('contact.privacyNoticeInformation', $html);
        self::assertStringNotContainsString('checkout.confirmLegalGuaranteeNotice', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
    }

    public function testGuestConversionDoesNotShowTheGuaranteeNotice(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Account:Convert />',
            [],
            $this->components([
                'ViewsTheme:Account:Convert' => ['Account', 'Convert'],
                'ViewsTheme:Account:Heading' => 'stub/empty.html.twig',
                'ViewsTheme:Form:Input' => 'stub/empty.html.twig',
            ]),
            ['stub/empty.html.twig' => ''],
        );

        self::assertStringContainsString('account.privacyNoticeTextModal', $html);
        self::assertStringNotContainsString('checkout.confirmLegalGuaranteeNotice', $html);
        self::assertStringNotContainsString('id="legalGuaranteeNoticeModal"', $html);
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

    /**
     * @param array<string, list<string>|string> $extra
     *
     * @return array<string, list<string>|string>
     */
    private function components(array $extra): array
    {
        return $extra + [
            'ViewsTheme:Form:Handler' => ['Form', 'Handler'],
            'ViewsTheme:Button' => ['Button'],
            'ViewsTheme:Captcha' => 'stub/empty.html.twig',
            'ViewsTheme:Privacy:Note' => ['Privacy', 'Note'],
            'ViewsTheme:Legal:GuaranteeNotice' => ['Legal', 'GuaranteeNotice'],
            'ViewsTheme:Legal:GuaranteeNotice:Modal' => ['Legal', 'GuaranteeNotice', 'Modal'],
            'ViewsTheme:Modal' => ['Modal'],
            'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
            'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
            'ViewsTheme:Backdrop' => ['Backdrop'],
            'ViewsTheme:Close' => ['Close'],
        ];
    }
}
