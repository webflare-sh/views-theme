<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Twig;

use Shopware\Core\Content\LegalGuaranteeNotice\LegalGuaranteeNoticeTwigFilter;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class ViPath extends AbstractExtension
{
    public function __construct(
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('vi_path', $this->generate(...)),
        ];
    }

    /**
     * Twig resolves `sw_garan_label_link` when the template is parsed. Shopware
     * before 6.7.16 has no such filter. The label renders the link only when
     * `vi_path('frontend.product.garan-label')` returns a path, the same release
     * that registers the real filter, so this stand-in is never called there.
     *
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        if (method_exists(LegalGuaranteeNoticeTwigFilter::class, 'garanLabelLink')) {
            return [];
        }

        return [
            new TwigFilter('sw_garan_label_link', static fn (?string $languageId): string => ''),
        ];
    }

    /**
     * Storefront path for a public route. Null when that route is not registered,
     * so a template can skip the link instead of failing the page.
     *
     * @param array<string, mixed> $parameters
     */
    public function generate(string $name, array $parameters = []): ?string
    {
        try {
            return $this->router->generate($name, $parameters);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
