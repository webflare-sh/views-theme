<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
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
use Twig\TokenParser\IncludeTokenParser;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\AnalyticsExtension;
use Webflare\ViewsTheme\Twig\ViUtilities;

abstract class ComponentRenderTestCase extends TestCase
{
    /**
     * @param array<string, mixed>                   $context
     * @param array<string, list<string>|string>     $anonymousComponents Component name => path segments below components/ (or a template name from $templates)
     * @param array<string, string>                  $templates           Additional inline templates (stubs)
     * @param array<string, array{
     *     class: class-string,
     *     factory: callable(): object,
     *     template: list<string>|string,
     *     post_mount?: list<string>
     * }>                                            $classComponents
     * @param array<string, mixed>                   $globals             Twig globals visible inside nested components
     */
    protected function renderComponent(
        string $template,
        array $context,
        array $anonymousComponents,
        array $templates = [],
        array $classComponents = [],
        array $globals = [],
    ): string {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');
        $fsLoader->addPath($viewsDir, 'Storefront');

        $twig = new Environment(new ChainLoader([new ArrayLoader(['entry.html.twig' => $template] + $templates), $fsLoader]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', fn (string $value, array $parameters = []): string => $this->translate($value, $parameters)));
        $twig->addFilter($this->sanitizeFilter());
        $twig->addFilter(new TwigFilter('currency', static fn (mixed $v): string => number_format((float) $v, 2)));
        $twig->addFunction(new TwigFunction('vi_icon', static fn (string $name, array $options = []): string => ''));
        $twig->addFunction(new TwigFunction('config', fn (string $key): mixed => $this->configValue($key)));
        $twig->addFilter(new TwigFilter('replace_recursive', static fn (array $a, array $b): array => array_replace_recursive($a, $b)));
        $twig->addTest(new TwigTest('string', static fn (mixed $v): bool => \is_string($v)));
        $twig->addFunction(new TwigFunction('feature', static fn (string $name): bool => false));
        $twig->addTokenParser(new class extends IncludeTokenParser {
            public function getTag(): string
            {
                return 'sw_include';
            }
        });

        foreach ($globals as $name => $value) {
            $twig->addGlobal($name, $value);
        }
        $this->extendEnvironment($twig);

        $stack = new ComponentStack();
        $map = [];
        foreach ($anonymousComponents as $name => $path) {
            $map[$name] = [
                'key' => $name,
                'template' => \is_string($path) ? $path : '@ViewsTheme/components/' . implode('/', $path) . '.html.twig',
                'anonymous' => true,
            ];
        }

        $locatorFactories = [];
        foreach ($classComponents as $name => $spec) {
            $locatorFactories[$name] = $spec['factory'];
            $componentTemplate = $spec['template'];
            $map[$name] = [
                'key' => $name,
                'template' => \is_string($componentTemplate)
                    ? $componentTemplate
                    : '@ViewsTheme/components/' . implode('/', $componentTemplate) . '.html.twig',
                'service_id' => $name,
                'class' => $spec['class'],
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
            ];
            if (isset($spec['post_mount'])) {
                $map[$name]['post_mount'] = $spec['post_mount'];
            }
        }

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            new ServiceLocator($locatorFactories),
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
        $twig->addExtension(new AnalyticsExtension(new SalesChannelContextAccessor(new RequestStack())));
        $twig->addExtension(new ViUtilities($stack, $factory));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            ComponentRuntime::class => static fn (): ComponentRuntime => new ComponentRuntime($renderer, new ServiceLocator([])),
        ]));

        return $twig->render('entry.html.twig', $context);
    }

    /**
     * Value of the config() Twig function (null by default).
     */
    protected function configValue(string $key): mixed
    {
        return null;
    }

    protected function sanitizeFilter(): TwigFilter
    {
        return new TwigFilter('sw_sanitize', static fn (string $value): string => $value);
    }

    /**
     * Call parent::extendEnvironment() when adding Twig helpers that also need the default path() stub.
     */
    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/' . $route));
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected function translate(string $value, array $parameters = []): string
    {
        return $value;
    }
}
