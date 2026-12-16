<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Twig;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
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
