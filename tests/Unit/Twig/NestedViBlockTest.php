<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class NestedViBlockTest extends ComponentRenderTestCase
{
    public static function slots(): iterable
    {
        yield ['Example', 'sample', 'ExampleDefault'];
        yield ['Account:Form:Personal', 'company', 'Address:Input:Company'];
        yield ['Account:Form:Personal', 'company', 'Address:Input:Company', true];
        yield ['Account:Register', 'account', 'Account:Input:Credentials'];
        yield ['Account:Order:Edit:Aside', 'submit', 'Button'];
        yield ['Checkout:Summary', 'submit', 'Button'];
        yield ['Newsletter:Form', 'submit', 'Button'];
    }

    #[DataProvider('slots')]
    public function testCallerControlsNestedSlot(string $component, string $slot, string $default, bool $showAccountType = false): void
    {
        $components = [
            'ViewsTheme:Grid' => ['Grid'],
            'ViewsTheme:Summary:Box' => ['Summary', 'Box'],
            'ViewsTheme:Form:Handler' => ['Form', 'Handler'],
            'ViewsTheme:Form:Input:Group' => ['Form', 'Input', 'Group'],
            'ViewsTheme:Account:Form:Personal' => ['Account', 'Form', 'Personal'],
            'ViewsTheme:Address:Input:AccountType' => ['Address', 'Input', 'AccountType'],
        ];
        foreach ([
            'Address:Input:Salutation', 'Address:Input:Title', 'Address:Input:Name', 'Account:Input:Birthday',
            'Address:Input:Company', 'Address:Form', 'Form:Input', 'Form:Toggle', 'Captcha', 'Privacy:Note', 'Button', 'Cart:Summary',
            'Checkout:ArrivalDate', 'Checkout:Confirm:Tos', 'Newsletter:Form:Messages',
        ] as $child) {
            $components['ViewsTheme:' . $child] = 'empty';
        }
        if ($showAccountType) {
            $components['ViewsTheme:Form:Toggle'] = ['Form', 'Toggle'];
            $components['ViewsTheme:Form:Select'] = 'empty';
        }
        $components['ViewsTheme:' . $default] = 'default';
        $components['ViewsTheme:' . $component] = $component === 'Example' ? 'example' : explode(':', $component);

        $templates = [
            'empty' => '',
            'default' => 'DEFAULT_SLOT',
            'example' => <<<'TWIG'
                <twig:ViewsTheme:Grid>
                    <twig:block name="sample">
                        {% vi_block sample %}<twig:ViewsTheme:ExampleDefault />{% endvi_block %}
                    </twig:block>
                    <twig:block name="content">
                        <twig:ViewsTheme:Form:Handler>
                            <twig:block name="content">
                                {% vi_block sample %}{% endvi_block %}
                            </twig:block>
                        </twig:ViewsTheme:Form:Handler>
                    </twig:block>
                </twig:ViewsTheme:Grid>
                TWIG,
        ];

        foreach ([null, 'CUSTOM_SLOT', ''] as $override) {
            $block = $override === null ? '' : "<twig:block name=\"$slot\">$override</twig:block>";
            $html = $this->renderComponent(
                "<twig:ViewsTheme:$component>$block</twig:ViewsTheme:$component>",
                ['page' => [], 'cva' => [], 'showCompany' => true, 'showAccountType' => $showAccountType],
                $components,
                $templates,
            );

            self::assertSame($override === null ? 1 : 0, substr_count($html, 'DEFAULT_SLOT'));
            self::assertSame($override === 'CUSTOM_SLOT' ? 1 : 0, substr_count($html, 'CUSTOM_SLOT'));
        }
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
    }
}
