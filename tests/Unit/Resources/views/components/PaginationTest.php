<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\ComponentFactory;
use Symfony\UX\TwigComponent\ComponentProperties;
use Symfony\UX\TwigComponent\ComponentRenderer;
use Symfony\UX\TwigComponent\ComponentStack;
use Symfony\UX\TwigComponent\ComponentTemplateFinder;
use Symfony\UX\TwigComponent\Twig\ComponentExtension;
use Symfony\UX\TwigComponent\Twig\ComponentLexer;
use Symfony\UX\TwigComponent\Twig\ComponentRuntime;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Pagination;
use Webflare\ViewsTheme\Twig\ViUtilities;

final class PaginationTest extends TestCase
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
        $viewsDir = \dirname(__DIR__, 5) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $twig = new Environment(new ChainLoader([new ArrayLoader(['entry.html.twig' => $template]), $fsLoader]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('vi_icon', static fn (string $name): string => ''));

        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/account/order', 'GET', $query));

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Pagination' => static fn (): Pagination => new Pagination($requestStack),
        ]);

        $map = [
            'ViewsTheme:Pagination' => [
                'key' => 'ViewsTheme:Pagination',
                'service_id' => Pagination::class,
                'class' => Pagination::class,
                'template' => '@ViewsTheme/components/Pagination.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Pagination:Item' => [
                'key' => 'ViewsTheme:Pagination:Item',
                'template' => '@ViewsTheme/components/Pagination/Item.html.twig',
                'anonymous' => true,
            ],
        ];

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            $components,
            new PropertyAccessor(),
            new EventDispatcher(),
            $map,
            [],
            $twig,
        );
        $renderer = new ComponentRenderer(
            $twig,
            new EventDispatcher(),
            $factory,
            new ComponentProperties(new PropertyAccessor()),
            $stack,
        );
        $twig->addExtension(new ComponentExtension());
        $twig->addExtension(new ViUtilities($stack, $factory));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            ComponentRuntime::class => static fn (): ComponentRuntime => new ComponentRuntime($renderer, new ServiceLocator([])),
        ]));

        return $twig->render('entry.html.twig');
    }
}
