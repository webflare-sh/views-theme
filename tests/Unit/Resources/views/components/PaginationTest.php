<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Pagination;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class PaginationTest extends ComponentRenderTestCase
{
    public function testOwnerComponentDefaultsToListingAndAcceptsNull(): void
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/account/order', 'GET', ['status' => 'open', 'period' => '30d', 'p' => '1']));

        $pagination = new Pagination($requestStack);
        self::assertSame('ViewsTheme:Product:Listing', $pagination->ownerComponent);

        $pagination->ownerComponent = null;
        $pagination->currentPage = 1;
        $pagination->totalPages = 3;
        $pagination->preserveQuery = true;
        $pagination->postMount([]);

        self::assertNull($pagination->ownerComponent);
        self::assertSame('?status=open&period=30d&p=2', $pagination->pageHref(2));
    }

    public function testNullOwnerComponentRendersNullListingOptionsOnItems(): void
    {
        $html = $this->renderPagination(
            '<twig:ViewsTheme:Pagination :currentPage="1" :totalPages="2" :preserveQuery="true" :ownerComponent="null" />',
            ['status' => 'open', 'p' => '1'],
        );

        self::assertStringContainsString('href="?status=open&amp;p=2"', $html);
        self::assertStringContainsString('&quot;listingComponent&quot;:null', $html);
        self::assertStringContainsString('&quot;listingSelector&quot;:null', $html);
        self::assertStringNotContainsString('ViewsTheme:Product:Listing', $html);
    }

    public function testDefaultOwnerComponentRendersListingOptionsOnItems(): void
    {
        $html = $this->renderPagination(
            '<twig:ViewsTheme:Pagination :currentPage="1" :totalPages="2" />',
        );

        self::assertStringContainsString('&quot;listingComponent&quot;:&quot;ViewsTheme:Product:Listing&quot;', $html);
        self::assertStringContainsString('href="?p=2"', $html);
    }

    /**
     * @param array<string, string> $query
     */
    private function renderPagination(string $template, array $query = []): string
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/account/order', 'GET', $query));

        return $this->renderComponent(
            $template,
            [],
            [
                'ViewsTheme:Pagination:Item' => ['Pagination', 'Item'],
            ],
            classComponents: [
                'ViewsTheme:Pagination' => [
                    'class' => Pagination::class,
                    'factory' => static fn (): Pagination => new Pagination($requestStack),
                    'template' => ['Pagination'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }
}
