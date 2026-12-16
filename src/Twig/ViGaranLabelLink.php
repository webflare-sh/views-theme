<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Twig;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ViGaranLabelLink extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('vi_garan_label_link', $this->link(...), ['needs_environment' => true]),
        ];
    }

    /**
     * Your Europe URL from Shopware's `sw_garan_label_link` filter.
     * Null when that filter is not registered, so the label can still render.
     */
    public function link(Environment $environment, ?string $languageId): ?string
    {
        if ($languageId === null || $languageId === '') {
            return null;
        }

        $filter = $environment->getFilter('sw_garan_label_link');
        if ($filter === null) {
            return null;
        }

        $callable = $filter->getCallable();
        if (!\is_callable($callable)) {
            return null;
        }

        $url = $callable($languageId);

        return \is_string($url) && $url !== '' ? $url : null;
    }
}
