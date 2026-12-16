<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Webflare\ViewsTheme\Twig\ViGaranLabelLink;

final class ViGaranLabelLinkTest extends TestCase
{
    public function testReturnsNullWhenTheCoreFilterIsMissing(): void
    {
        $link = new ViGaranLabelLink();

        self::assertNull($link->link(new Environment(new ArrayLoader()), 'language-1'));
        self::assertNull($link->link($this->environmentWithFilter(), null));
        self::assertNull($link->link($this->environmentWithFilter(), ''));
    }

    public function testDelegatesToTheCoreFilter(): void
    {
        $link = new ViGaranLabelLink();

        self::assertSame(
            '/your-europe/language-1',
            $link->link($this->environmentWithFilter(), 'language-1'),
        );
    }

    private function environmentWithFilter(): Environment
    {
        $environment = new Environment(new ArrayLoader());
        $environment->addFilter(new TwigFilter(
            'sw_garan_label_link',
            static fn (string $languageId): string => '/your-europe/' . $languageId,
        ));

        return $environment;
    }
}
