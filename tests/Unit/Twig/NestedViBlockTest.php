<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use Shopware\Core\Content\Media\MediaEntity;
use Twig\Environment;
use Twig\TokenParser\IncludeTokenParser;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Struct\ConfiguratorOptionFace;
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

    public static function forwardedSlots(): iterable
    {
        yield ['Account:Convert', 'captcha', 'CAPTCHA'];
        yield ['Account:GuestAuth', 'title', 'account.orderGuestLoginTitle'];
        yield ['Account:Login', 'redirect', 'name="redirectTo"'];
        yield ['Account:Login', 'error', 'LOGIN_ERROR'];
        yield ['Account:Login', 'description', 'account.loginFormDescription'];
        yield ['Account:Login', 'username', 'account.loginMailLabel'];
        yield ['Account:Login', 'password', 'account.loginPasswordLabel'];
        yield ['Account:Login', 'actions', 'LOGIN_ACTIONS'];
        yield ['Account:Recover', 'title', 'account.profileRecoverPasswordTitle'];
        yield ['Account:Register', 'personal', 'viewsTheme.account.personalHeading'];
        yield ['Account:Register', 'billing', 'account.registerAddressBillingHeader'];
        yield ['Account:Register', 'shipping', 'SHIPPING_TOGGLE'];
        yield ['Account:Register', 'captcha', 'CAPTCHA'];
        yield ['Account:Register', 'footer', 'viewsTheme.account.requiredFields'];
        yield ['Account:Register', 'submit', 'vi-account-register__submit'];
        yield ['Account:ResetPassword', 'title', 'account.profileRecoverPasswordTitle'];
        yield ['Account:Sidebar', 'greeting', 'account.greetings'];
        yield ['Account:Sidebar', 'logout', 'frontend.account.logout.page'];
        yield ['Address:Editor', 'hidden', null];
        yield ['Address:Editor', 'fields', 'vi-address-editor__fields'];
        yield ['Address:Editor', 'hint', 'viewsTheme.account.requiredFields'];
        yield ['Address:Editor', 'actions', 'vi-address-editor__actions'];
        yield ['Cms:DescriptionReviews', 'tabDescription', 'detail.tabsDescription'];
        yield ['Cms:DescriptionReviews', 'tabReviews', 'detail.tabsReview'];
        yield ['Cms:DescriptionReviews', 'panelDescription', 'PRODUCT_DETAIL'];
        yield ['Cms:DescriptionReviews', 'panelReviews', 'REVIEW_PANEL'];
        yield ['Cms:DescriptionReviews:Accordion', 'description', 'detail.tabsDescription'];
        yield ['Cms:DescriptionReviews:Accordion', 'reviews', 'detail.tabsReview'];
        yield ['Page:Footer', 'services', 'FOOTER_SERVICES'];
        yield ['Product:Configurator:Option', 'media', 'vi-variant-option__media'];
        yield ['Product:Configurator:Option', 'name', 'vi-variant-option__name'];
        yield ['Review:Form', 'forward', 'name="parentId"'];
        yield ['Review:Form', 'rating', 'REVIEW_RATING'];
        yield ['Review:Form', 'title', 'detail.reviewFormTitleLabel'];
        yield ['Review:Form', 'message', 'detail.reviewFormContentLabel'];
        yield ['Review:Form', 'footer', 'viewsTheme.account.requiredFields'];
    }

    #[DataProvider('forwardedSlots')]
    public function testForwardedSlot(string $component, string $slot, ?string $default): void
    {
        $components = [];
        foreach ([
            $component, 'Form:Handler', 'Grid', 'Button', 'Account:Actions', 'Page:Footer:Bottom',
            'Tabs', 'Tabs:List', 'Tabs:Tab', 'Tabs:Panel', 'Accordion', 'Accordion:Item',
            'Accordion:Header', 'Accordion:Panel',
        ] as $host) {
            $components['ViewsTheme:' . $host] = explode(':', $host);
        }

        $templates = ['configurator-option-img-thumbnails' => '{{ attributes.class }}'];
        foreach ([
            'Account:Heading' => '',
            'Privacy:Note' => '',
            'Form:Input' => '{{ attributes.all().label }}',
            'Form:Textarea' => '{{ attributes.all().label }}',
            'Captcha' => 'CAPTCHA',
            'Alert' => 'LOGIN_ERROR',
            'Account:Login:Actions' => 'LOGIN_ACTIONS',
            'Account:Form:Personal' => '{{ attributes.all().heading }}',
            'Address:Form' => '{{ attributes.all().heading }}',
            'Form:Toggle' => 'SHIPPING_TOGGLE',
            'Product:Description:Detail' => 'PRODUCT_DETAIL',
            'Review:Panel' => 'REVIEW_PANEL',
            'Review:Form:Rating' => 'REVIEW_RATING',
            'Page:Footer:Newsletter' => '',
            'Page:Footer:Main' => '',
            'Page:Footer:Services' => 'FOOTER_SERVICES',
        ] as $child => $template) {
            $components['ViewsTheme:' . $child] = $child;
            $templates[$child] = $template;
        }

        if ($component === 'Cms:DescriptionReviews:Accordion') {
            $component = 'Cms:DescriptionReviews';
            $components['ViewsTheme:' . $component] = ['Cms', 'DescriptionReviews', 'Accordion'];
        }

        $props = match ($component) {
            'Account:GuestAuth' => 'redirectTo="login"',
            'Account:Login' => ':loginError="true"',
            'Account:Sidebar' => 'activeRoute="home"',
            'Account:ResetPassword' => ':page="page"',
            default => '',
        };
        $context = [
            'page' => [], 'cva' => [], 'context' => ['customer' => ['firstName' => 'Sam']],
            'isLoggedIn' => true, 'parentId' => 'parent', 'footer' => ['serviceMenu' => []],
            'showReview' => true, 'reviews' => true, 'product' => true, 'productId' => 'product',
            'optionId' => 'option', 'face' => new ConfiguratorOptionFace('media', 'Red', media: new MediaEntity()),
        ];

        foreach ([null, 'CUSTOM_SLOT', ''] as $override) {
            $block = $override === null ? '' : "<twig:block name=\"$slot\">$override</twig:block>";
            $html = $this->renderComponent(
                "<twig:ViewsTheme:$component $props>$block</twig:ViewsTheme:$component>",
                $context,
                $components,
                $templates,
            );

            if ($default !== null) {
                self::assertSame($override === null ? 1 : 0, substr_count($html, $default), $html);
            }
            self::assertSame($override === 'CUSTOM_SLOT' ? 1 : 0, substr_count($html, 'CUSTOM_SLOT'), $html);
        }
    }

    public function testSelectionForwardsControlAndInputAttributes(): void
    {
        foreach (['radio', 'checkbox'] as $type) {
            $html = $this->renderComponent(
                <<<'TWIG'
                    <twig:ViewsTheme:Form:Selection
                        :type="type" name="original" control:name="selected" control:class="custom-control"
                        input:class="custom-input" input:data-marker="inner" data-card="outer"
                        label="Option" label:data-copy="name" description="Details" description:data-copy="info"
                    />
                    TWIG,
                ['type' => $type],
                [
                    'ViewsTheme:Form:Selection' => ['Form', 'Selection'],
                    'ViewsTheme:Form:Radio' => ['Form', 'Radio'],
                    'ViewsTheme:Form:Checkbox' => ['Form', 'Checkbox'],
                ],
            );

            self::assertSame(1, substr_count($html, 'data-card="outer"'));
            self::assertStringContainsString('flex-fill min-w-0 custom-control', $html);
            self::assertStringContainsString('name="selected"', $html);
            self::assertStringContainsString('data-marker="inner"', $html);
            self::assertStringContainsString('custom-input', $html);
            self::assertStringContainsString('data-copy="name"', $html);
            self::assertStringContainsString('data-copy="info"', $html);
        }
    }

    public function testActiveFilterForwardsChipLabelThroughList(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Filter:Active chip:label:data-marker="chip-label" />',
            [],
            [
                'ViewsTheme:Filter:Active' => ['Filter', 'Active'],
                'ViewsTheme:Filter:Active:List' => ['Filter', 'Active', 'List'],
                'ViewsTheme:Filter:Active:Chip' => ['Filter', 'Active', 'Chip'],
                'ViewsTheme:Filter:Reset' => ['Filter', 'Reset'],
                'ViewsTheme:Button' => ['Button'],
            ],
        );

        self::assertMatchesRegularExpression('/<span[^>]*data-active-chip-label[^>]*data-marker="chip-label"/', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addTokenParser(new class extends IncludeTokenParser {
            public function getTag(): string
            {
                return 'sw_thumbnails';
            }
        });
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
    }
}
