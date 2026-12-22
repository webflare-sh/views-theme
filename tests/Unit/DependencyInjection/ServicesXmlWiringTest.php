<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use SimpleXMLElement;
use Symfony\Component\Config\Util\XmlUtils;

final class ServicesXmlWiringTest extends TestCase
{
    public function testServiceClassesAndConstructorArguments(): void
    {
        $document = XmlUtils::loadFile(\dirname(__DIR__, 3) . '/src/Resources/config/services.xml');
        $xml = simplexml_import_dom($document);
        $xml->registerXPathNamespace('di', 'http://symfony.com/schema/dic/services');
        $services = $xml->xpath('//di:service');
        self::assertNotEmpty($services);

        foreach ($services as $service) {
            $id = (string) $service['id'];
            $abstract = filter_var((string) $service['abstract'], FILTER_VALIDATE_BOOL);
            $synthetic = filter_var((string) $service['synthetic'], FILTER_VALIDATE_BOOL);
            $indirect = $abstract || $synthetic || isset($service['alias']);
            $class = (string) $service['class'];
            if ($class === '') {
                if ($indirect || !str_contains($id, '\\')) {
                    continue;
                }
                $class = $id;
            }

            self::assertTrue(class_exists($class) || interface_exists($class), "Cannot autoload $class for service $id");

            if ($indirect || isset($service->factory) || !str_starts_with($class, 'Webflare\\ViewsTheme\\')) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            if ($reflection->isInstantiable()) {
                $autowire = $service['autowire'] ?? $xml->services->defaults['autowire'] ?? 'false';
                $this->assertConstructorArguments($service, $reflection, filter_var((string) $autowire, FILTER_VALIDATE_BOOL));
            }
        }
    }

    private function assertConstructorArguments(SimpleXMLElement $service, ReflectionClass $class, bool $autowire): void
    {
        $parameters = $class->getConstructor()?->getParameters() ?? [];
        $byName = [];
        foreach ($parameters as $position => $parameter) {
            $byName['$' . $parameter->name] = $position;
        }

        $next = 0;
        $supplied = [];
        foreach ($service->argument as $argument) {
            $key = (string) ($argument['index'] ?? $argument['key'] ?? $argument['name'] ?? $next);
            if (ctype_digit($key)) {
                $position = (int) $key;
                $next = max($next, $position + 1);
            } else {
                self::assertArrayHasKey($key, $byName, "Unknown constructor argument $key for $class->name");
                $position = $byName[$key];
            }

            $parameter = $parameters[$position] ?? null;
            if ($parameter === null && $class->getConstructor()?->isVariadic()) {
                $parameter = end($parameters);
            }
            self::assertNotNull($parameter, "Unexpected constructor argument $key for $class->name");
            self::assertArrayNotHasKey($position, $supplied, "Duplicate argument $key for $class->name");
            $supplied[$position] = true;

            $id = (string) $argument['id'];
            if ((string) $argument['type'] === 'service' && (class_exists($id) || interface_exists($id))) {
                $type = $parameter->getType();
                self::assertTrue(
                    $this->acceptsService($type, $id),
                    "$class->name expects $type for \$$parameter->name, got $id",
                );
            }
        }

        if (!$autowire) {
            foreach ($parameters as $position => $parameter) {
                if (!$parameter->isOptional()) {
                    self::assertArrayHasKey($position, $supplied, "Missing \$$parameter->name for $class->name");
                }
            }
        }
    }

    private function acceptsService(?ReflectionType $type, string $id): bool
    {
        if ($type instanceof ReflectionUnionType) {
            return array_any($type->getTypes(), fn (ReflectionType $part) => $this->acceptsService($part, $id));
        }
        if ($type instanceof ReflectionIntersectionType) {
            return array_all($type->getTypes(), fn (ReflectionType $part) => $this->acceptsService($part, $id));
        }
        if (!$type instanceof ReflectionNamedType) {
            return true;
        }

        return match ($type->getName()) {
            'mixed', 'object' => true,
            'iterable' => is_a($id, \Traversable::class, true),
            'callable' => method_exists($id, '__invoke'),
            default => is_a($id, $type->getName(), true),
        };
    }
}
