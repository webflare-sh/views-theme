<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Page;

use PHPUnit\Framework\TestCase;

final class FooterTest extends TestCase
{
    private const RESOURCES = __DIR__ . '/../../../../../../src/Resources/';

    public function testNewsletterConfigOptionIsBooleanAndEnabledByDefault(): void
    {
        $config = new \SimpleXMLElement((string) file_get_contents(self::RESOURCES . 'config/config.xml'));
        $fields = $config->xpath('//input-field[name="footerNewsletterActive"]');

        self::assertCount(1, $fields);
        $field = $fields[0];
        self::assertSame('bool', (string) $field['type']);
        self::assertSame('true', (string) $field->defaultValue);
        self::assertSame('Show newsletter subscribe form in the footer', (string) $field->label);
        self::assertSame(2, \count($field->label));
    }

    public function testNewsletterBlockIsGuardedByConfigAndKeptForOverrides(): void
    {
        $source = (string) file_get_contents(self::RESOURCES . 'views/components/Page/Footer.html.twig');

        self::assertMatchesRegularExpression(
            '/{% block newsletter %}.*?config\(\'ViewsTheme\.config\.footerNewsletterActive\'\).*?{% if footerNewsletterActive is null or footerNewsletterActive %}.*?<twig:ViewsTheme:Page:Footer:Newsletter.*?{% endif %}.*?{% endblock %}/s',
            $source,
        );
    }
}
