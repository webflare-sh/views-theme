<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Account;

use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Twig\Environment;
use Twig\TwigFunction;

final class HeaderLoginTest extends ComponentRenderTestCase
{
    public function testHeaderLoginFieldsKeepVisuallyHiddenCoreLabels(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Account:Menu />',
            [],
            [
                'ViewsTheme:Account:Menu' => ['Account', 'Menu'],
                'ViewsTheme:Account:Login' => ['Account', 'Login'],
                'ViewsTheme:Account:Login:Actions' => ['Account', 'Login', 'Actions'],
                'ViewsTheme:Form:Handler' => ['Form', 'Handler'],
                'ViewsTheme:Form:Input' => ['Form', 'Input'],
                'ViewsTheme:Button' => ['Button'],
            ],
        );

        self::assertSame(1, preg_match('/<label\b[^>]*\bfor="([^"]+-mail)"[^>]*\bclass="[^"]*\bvisually-hidden\b[^"]*"[^>]*>[^<]*account\.loginMailLabel/', $html, $mail));
        self::assertMatchesRegularExpression('/<input\b[^>]*\btype="email"[^>]*\bid="' . preg_quote($mail[1], '/') . '"/', $html);

        self::assertSame(1, preg_match('/<label\b[^>]*\bfor="([^"]+-password)"[^>]*\bclass="[^"]*\bvisually-hidden\b[^"]*"[^>]*>[^<]*account\.loginPasswordLabel/', $html, $password));
        self::assertMatchesRegularExpression('/<input\b[^>]*\btype="password"[^>]*\bid="' . preg_quote($password[1], '/') . '"/', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/' . $route));
        $twig->addFunction(new TwigFunction('seoUrl', static fn (string $route): string => '/seo/' . $route));
        $twig->addGlobal('context', (object) ['customer' => null]);
    }
}
