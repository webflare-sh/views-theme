<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\storefront;

use DOMDocument;
use DOMXPath;
use Shopware\Core\Content\Newsletter\SalesChannel\NewsletterSubscribeRoute;
use Shopware\Core\Framework\Adapter\Twig\Extension\TwigFeaturesWithInheritanceExtension;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinderInterface;
use Shopware\Core\Framework\Adapter\Twig\TemplateScopeDetector;
use Shopware\Core\Framework\Adapter\Twig\TokenParser\ExtendsTokenParser;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Page\Title;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class AccountBridgeOwnershipTest extends ComponentRenderTestCase
{
    public function testAccountBridgesDelegateToThemeComponentsWithoutLegacyHooks(): void
    {
        $root = \dirname(__DIR__, 5) . '/src/Resources/views/storefront';
        $bridges = Finder::create()->files()->name('*.html.twig')->in([$root . '/page/account', $root . '/component/account']);

        foreach ($bridges as $bridge) {
            $path = $bridge->getRelativePathname();
            $source = $bridge->getContents();
            $orderFragment = \in_array($bridge->getRelativePath(), ['order', 'order-history'], true)
                && $bridge->getFilename() !== 'index.html.twig';
            $addressFragment = \in_array($path, [
                'address.html.twig',
                'addressbook/address-item.html.twig',
                'addressbook/address-actions.html.twig',
                'addressbook/default-address-actions.html.twig',
            ], true);

            $prefix = $orderFragment || $addressFragment ? '<twig:ViewsTheme:' : '<twig:ViewsTheme:Account:';
            self::assertStringContainsString($prefix, $source, $path);
            self::assertDoesNotMatchRegularExpression(
                '/data-form-(handler|auto-submit|ajax-submit)|data-order-detail-loader|data-address-manager'
                . '|account-aside|js-form-field-toggle-guest-mode|page_account_main_content/',
                $source,
                $path,
            );
        }
    }

    public function testOrderHistoryShowsTheActiveNavigationLinkAndEmptyState(): void
    {
        $html = $this->renderComponent(
            "{% include '@ViewsTheme/storefront/page/account/order-history/index.html.twig' %}",
            ['page' => ['orders' => ['total' => 0]]],
            [
                'ViewsTheme:Account:Page' => ['Account', 'Page'],
                'ViewsTheme:Account:Sidebar' => ['Account', 'Sidebar'],
                'ViewsTheme:Account:Actions' => ['Account', 'Actions'],
                'ViewsTheme:Account:Orders' => ['Account', 'Orders'],
                'ViewsTheme:Account:Heading' => ['Account', 'Heading'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Alert' => ['Alert'],
            ],
            ['@Storefront/storefront/page/account/order-history/index.html.twig' => '{% block page_account %}{% endblock %}'],
            [
                'ViewsTheme:Page:Title' => [
                    'class' => Title::class,
                    'factory' => static fn () => new Title(),
                    'template' => ['Page', 'Title'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        $xpath = $this->parse($html);
        self::assertCount(1, $xpath->query('//nav//a[@aria-current="page"]'));
        self::assertSame('/frontend.account.order.page', $xpath->evaluate('string(//nav//a[@aria-current="page"]/@href)'));
        self::assertSame('account.ordersInfoEmpty', $xpath->evaluate('normalize-space(//*[@role="alert"])'));
    }

    public function testPasswordRecoveryPostsARequiredEmailAddress(): void
    {
        $html = $this->renderComponent(
            "{% include '@ViewsTheme/storefront/page/account/profile/recover-password.html.twig' %}",
            [],
            [
                'ViewsTheme:Account:Recover' => ['Account', 'Recover'],
                'ViewsTheme:Form:Handler' => ['Form', 'Handler'],
                'ViewsTheme:Form:Input' => ['Form', 'Input'],
                'ViewsTheme:Button' => ['Button'],
            ],
            ['@Storefront/storefront/page/account/profile/recover-password.html.twig' => '{% block page_account_profile_recover_password %}{% endblock %}'],
        );

        $xpath = $this->parse($html);
        $form = '//form[@method="post" and @action="/frontend.account.recover.request"]';
        self::assertCount(1, $xpath->query($form . '//input[@type="email" and @name="email[email]" and @required]'));
        self::assertCount(1, $xpath->query($form . '//button[@type="submit"]'));
    }

    public function testNewsletterSwitchReflectsTheSubscriptionStatus(): void
    {
        $statuses = [
            NewsletterSubscribeRoute::STATUS_OPT_IN => true,
            NewsletterSubscribeRoute::STATUS_OPT_OUT => false,
        ];
        foreach ($statuses as $status => $checked) {
            $html = $this->renderComponent(
                "{% include '@ViewsTheme/storefront/page/account/newsletter.html.twig' %}",
                ['newsletterAccountPagelet' => ['newsletterStatus' => $status, 'messages' => []]],
                [
                    'ViewsTheme:Account:Newsletter' => ['Account', 'Newsletter'],
                    'ViewsTheme:Form:Handler' => ['Form', 'Handler'],
                    'ViewsTheme:Form:Switch' => ['Form', 'Switch'],
                ],
                ['@Storefront/storefront/page/account/newsletter.html.twig' => '{% block page_account_overview_newsletter_content_inner %}{% endblock %}'],
            );

            $xpath = $this->parse($html);
            $input = '//form[@action="/frontend.account.newsletter"]//input[@role="switch" and @name="option"]';
            self::assertCount(1, $xpath->query($input));
            self::assertSame($checked, $xpath->evaluate("boolean($input/@checked)"), $status);
        }
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $finder = $this->createStub(TemplateFinderInterface::class);
        $finder->method('find')->willReturnArgument(0);
        $twig->addTokenParser(new ExtendsTokenParser($finder, new TemplateScopeDetector(new RequestStack())));
        $twig->addExtension(new TwigFeaturesWithInheritanceExtension($finder));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/' . $route));
        $twig->addGlobal('app', ['request' => new Request(attributes: ['_route' => 'frontend.account.order.page'])]);
        $twig->addGlobal('context', ['customer' => ['guest' => false]]);
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, \LIBXML_NOERROR);

        return new DOMXPath($document);
    }
}
