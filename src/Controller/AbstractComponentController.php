<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Controller;

use Webflare\ViewsTheme\Service\ComponentHtmlRenderer;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelAnalytics\SalesChannelAnalyticsEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\TwigComponent\ComponentRendererInterface;

/**
 * Base for XHR controllers that render UX Twig components.
 *
 * Mirrors StorefrontController::renderStorefront SEO/media placeholder replacement —
 * raw createAndRender output must not be returned without it.
 */
abstract class AbstractComponentController extends StorefrontController
{
    public function __construct(
        protected readonly ComponentRendererInterface $components,
        protected readonly ComponentHtmlRenderer $htmlRenderer,
    ) {
    }

    /**
     * @param array<string, mixed> $props
     */
    protected function renderComponent(string $name, array $props = []): Response
    {
        $content = $this->htmlRenderer->render($name, $props);

        $response = new Response($content);
        $response->headers->set('x-robots-tag', 'noindex');
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');

        return $response;
    }

    protected function replaceStorefrontPlaceholders(string $content): string
    {
        return $this->htmlRenderer->replaceStorefrontPlaceholders($content);
    }

    /**
     * Same lookup as core SalesChannelAnalyticsLoader. Component XHR renders do not
     * receive the storefront page variable, so the hidden line-item block needs the entity.
     */
    protected function loadStorefrontAnalytics(SalesChannelContext $context): ?SalesChannelAnalyticsEntity
    {
        $analyticsId = $context->getSalesChannel()->getAnalyticsId();
        if ($analyticsId === null || $analyticsId === '') {
            return null;
        }

        /** @var EntityRepository $repository */
        $repository = $this->container->get('sales_channel_analytics.repository');
        $analytics = $repository->search(new Criteria([$analyticsId]), $context->getContext())->getEntities()->first();

        return $analytics instanceof SalesChannelAnalyticsEntity ? $analytics : null;
    }
}
