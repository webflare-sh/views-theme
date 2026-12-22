<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Media\MediaUrlPlaceholderHandlerInterface;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Framework\Routing\RequestTransformer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Webflare\ViewsTheme\Controller\AbstractComponentController;
use Webflare\ViewsTheme\Service\ComponentHtmlRenderer;

final class ComponentHtmlRendererTest extends TestCase
{
    private const HOST = 'https://store.example';

    private RequestStack $requests;
    private ComponentRendererInterface&MockObject $components;
    private MediaUrlPlaceholderHandlerInterface&MockObject $media;
    private SeoUrlPlaceholderHandlerInterface&MockObject $seo;
    private ComponentHtmlRenderer $renderer;

    protected function setUp(): void
    {
        $this->requests = new RequestStack();
        $this->components = $this->createMock(ComponentRendererInterface::class);
        $this->media = $this->createMock(MediaUrlPlaceholderHandlerInterface::class);
        $this->seo = $this->createMock(SeoUrlPlaceholderHandlerInterface::class);
        $this->renderer = new ComponentHtmlRenderer($this->components, $this->requests, $this->media, $this->seo);
    }

    public function testRenderPassesComponentOutputThroughMediaThenSeoForCurrentRequest(): void
    {
        $channel = $this->createStub(SalesChannelContext::class);
        $this->requests->push(new Request());
        $this->requests->push(new Request(attributes: [
            PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT => $channel,
            RequestTransformer::STOREFRONT_URL => self::HOST,
        ]));

        $this->components->expects(self::once())->method('createAndRender')
            ->with('ViewsTheme:Alert', ['type' => 'info'])->willReturn('raw');
        $this->media->expects(self::once())->method('replace')->with('raw')->willReturn('with media');
        $this->seo->expects(self::once())->method('replace')
            ->with('with media', self::HOST, self::identicalTo($channel))->willReturn('resolved');

        self::assertSame('resolved', $this->renderer->render('ViewsTheme:Alert', ['type' => 'info']));
    }

    public function testWithoutRequestLeavesContentUntouched(): void
    {
        $this->media->expects(self::never())->method('replace');
        $this->seo->expects(self::never())->method('replace');

        self::assertSame('<p>raw</p>', $this->renderer->replaceStorefrontPlaceholders('<p>raw</p>'));
    }

    public static function incompleteAttributes(): iterable
    {
        yield 'missing context' => [false, self::HOST];
        yield 'missing host' => [true, null];
        yield 'empty host' => [true, ''];
        yield 'non-string host' => [true, 42];
    }

    #[DataProvider('incompleteAttributes')]
    public function testIncompleteRequestOnlyReplacesMedia(bool $hasContext, string|int|null $host): void
    {
        $request = new Request();
        if ($hasContext) {
            $request->attributes->set(
                PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT,
                $this->createStub(SalesChannelContext::class),
            );
        }
        if ($host !== null) {
            $request->attributes->set(RequestTransformer::STOREFRONT_URL, $host);
        }
        $this->requests->push($request);
        $this->media->expects(self::once())->method('replace')->with('raw')->willReturn('with media');
        $this->seo->expects(self::never())->method('replace');

        self::assertSame('with media', $this->renderer->replaceStorefrontPlaceholders('raw'));
    }

    public function testControllerReturnsResolvedHtmlAndReplacesStandaloneFragments(): void
    {
        $controller = new class($this->components, $this->renderer) extends AbstractComponentController {
            public function alert(): Response
            {
                return $this->renderComponent('ViewsTheme:Alert', ['type' => 'warning']);
            }

            public function fragment(string $html): string
            {
                return $this->replaceStorefrontPlaceholders($html);
            }
        };

        $this->requests->push(new Request());
        $this->components->expects(self::once())->method('createAndRender')
            ->with('ViewsTheme:Alert', ['type' => 'warning'])->willReturn('alert');
        $this->media->expects(self::exactly(2))->method('replace')->willReturnMap([
            ['alert', '<div>resolved</div>'],
            ['fragment', '<span>resolved</span>'],
        ]);

        $response = $controller->alert();

        self::assertSame('<div>resolved</div>', $response->getContent());
        self::assertSame('noindex', $response->headers->get('x-robots-tag'));
        self::assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        self::assertSame('<span>resolved</span>', $controller->fragment('fragment'));
    }
}
