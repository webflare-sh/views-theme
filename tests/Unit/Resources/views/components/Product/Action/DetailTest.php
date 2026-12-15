<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\Action;

use Webflare\ViewsTheme\Resources\views\components\Product\Action\Detail;
use Webflare\ViewsTheme\Service\ProductDetailUrlBuilder;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class DetailTest extends ComponentRenderTestCase
{
    public function testIconOnlyDetailLinkKeepsTheCoreSnippetAsItsName(): void
    {
        $html = $this->render('<twig:ViewsTheme:Product:Action:Detail href="/detail" :label="false" />');

        self::assertMatchesRegularExpression('/<a\b[^>]*\baria-label="listing\.boxProductDetails"/', $html);
        self::assertDoesNotMatchRegularExpression('/>\s*listing\.boxProductDetails\s*</', $html);
    }

    public function testVisibleDetailLabelIsTheName(): void
    {
        $html = $this->render('<twig:ViewsTheme:Product:Action:Detail href="/detail" />');

        self::assertStringContainsString('listing.boxProductDetails', $html);
        self::assertStringNotContainsString('aria-label=', $html);
    }

    private function render(string $template): string
    {
        return $this->renderComponent(
            $template,
            [],
            [
                'ViewsTheme:Button' => ['Button'],
            ],
            [],
            [
                'ViewsTheme:Product:Action:Detail' => [
                    'class' => Detail::class,
                    'factory' => fn (): Detail => new Detail(new ProductDetailUrlBuilder(
                        $this->createStub(SeoUrlPlaceholderHandlerInterface::class),
                        new RequestStack(),
                    )),
                    'template' => ['Product', 'Action', 'Detail'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }
}
