<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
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
use Twig\TwigTest;
use Webflare\ViewsTheme\Twig\ViUtilities;

abstract class ComponentRenderTestCase extends TestCase
{
    /**
     * @param array<string, mixed>        $context
     * @param array<string, list<string>> $anonymousComponents component name => path segments below components/
     */
    protected function renderComponent(string $template, array $context, array $anonymousComponents): string
    {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $twig = new Environment(new ChainLoader([new ArrayLoader(['entry.html.twig' => $template]), $fsLoader]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('currency', static fn (mixed $v): string => number_format((float) $v, 2)));
        $twig->addFunction(new TwigFunction('vi_icon', static fn (string $name): string => ''));
        $twig->addFunction(new TwigFunction('config', static fn (string $key): ?string => null));
        $twig->addFilter(new TwigFilter('replace_recursive', static fn (array $a, array $b): array => array_replace_recursive($a, $b)));
        $twig->addTest(new TwigTest('string', static fn (mixed $v): bool => \is_string($v)));
        $twig->addFunction(new TwigFunction('feature', static fn (string $name): bool => false));

        $stack = new ComponentStack();
        $map = [];
        foreach ($anonymousComponents as $name => $path) {
            $map[$name] = [
                'key' => $name,
                'template' => '@ViewsTheme/components/' . implode('/', $path) . '.html.twig',
                'anonymous' => true,
            ];
        }

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            new ServiceLocator([]),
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

        return $twig->render('entry.html.twig', $context);
    }
}
