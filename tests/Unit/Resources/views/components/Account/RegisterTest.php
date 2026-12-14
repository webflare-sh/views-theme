<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Account;

use Webflare\ViewsTheme\Resources\views\components\Account\Register;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\AccountType;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Company;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Name;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Salutation;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Title;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\ViUtilities;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Validation\DataBag\DataBag;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Contracts\Translation\TranslatorInterface;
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

final class RegisterTest extends TestCase
{
    #[DataProvider('createAccountCheckedProvider')]
    public function testCreateAccountChecked(
        mixed $data,
        bool $guestSelectable,
        int $createDefault,
        bool $expected,
    ): void {
        $component = $this->createComponent($createDefault);
        $component->data = $data;
        $component->guestSelectable = $guestSelectable;
        $component->postMount([]);

        self::assertSame($expected, $component->createAccountChecked);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: bool, 2: int, 3: bool}>
     */
    public static function createAccountCheckedProvider(): iterable
    {
        yield 'empty bag guest config on' => [new DataBag(), true, 1, true];
        yield 'empty bag guest config off' => [new DataBag(), true, 0, false];
        yield 'null data guest config on' => [null, true, 1, true];
        yield 'repost guest omits key despite config on' => [new DataBag(['email' => 'a@b.c']), true, 1, false];
        yield 'repost create account true' => [new DataBag(['email' => 'a@b.c', 'createCustomerAccount' => 'true']), true, 0, true];
        yield 'repost create account 1' => [new DataBag(['email' => 'a@b.c', 'createCustomerAccount' => '1']), true, 0, true];
        yield 'account register ignores config off' => [new DataBag(), false, 0, true];
        yield 'account register ignores omitted key on filled bag' => [new DataBag(['email' => 'a@b.c']), false, 0, true];
    }

    public function testPersonalDataMergesTopLevelRepostValuesIntoBillingAddress(): void
    {
        $component = $this->createComponent(1);
        $component->data = new RequestDataBag([
            'salutationId' => 'sal-mr',
            'accountType' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'title' => 'Dr.',
            'vatIds' => ['DE123456789'],
            'birthdayDay' => '15',
            'birthdayMonth' => '6',
            'birthdayYear' => '1990',
            'billingAddress' => [
                'firstName' => 'Max',
                'lastName' => 'Mustermann',
                'company' => 'Acme GmbH',
                'department' => 'Sales',
            ],
        ]);
        $component->postMount([]);

        self::assertIsArray($component->personalData);
        self::assertSame('sal-mr', $component->personalData['salutationId']);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_BUSINESS, $component->personalData['accountType']);
        self::assertSame('Dr.', $component->personalData['title']);
        self::assertSame(['DE123456789'], $component->personalData['vatIds']);
        self::assertSame('15', $component->personalData['birthdayDay']);
        self::assertSame('6', $component->personalData['birthdayMonth']);
        self::assertSame('1990', $component->personalData['birthdayYear']);
        self::assertSame('Max', $component->personalData['firstName']);
        self::assertSame('Mustermann', $component->personalData['lastName']);
        self::assertSame('Acme GmbH', $component->personalData['company']);
        self::assertSame('Sales', $component->personalData['department']);
    }

    public function testRegisterRendersTopLevelPersonalNamesForBillingAndPrefixedNamesForShipping(): void
    {
        $data = new RequestDataBag([
            'salutationId' => 'sal-mr',
            'accountType' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'title' => 'Dr.',
            'vatIds' => ['DE123456789'],
            'billingAddress' => [
                'firstName' => 'Max',
                'lastName' => 'Mustermann',
                'company' => 'Acme GmbH',
            ],
            'shippingAddress' => [
                'salutationId' => 'sal-mrs',
                'accountType' => CustomerEntity::ACCOUNT_TYPE_PRIVATE,
                'title' => 'Prof.',
                'firstName' => 'Erika',
                'lastName' => 'Musterfrau',
            ],
        ]);

        $html = $this->renderRegister($data);

        self::assertStringContainsString('id="billingAddressaccountType" name="accountType" violation="/accountType"', $html);
        self::assertStringContainsString('id="billingAddresspersonalSalutation" name="salutationId" violation="/salutationId" value="sal-mr"', $html);
        self::assertStringContainsString('id="billingAddresspersonalTitle" name="title" violation="/title" value="Dr."', $html);
        self::assertStringContainsString('name="billingAddress[firstName]"', $html);
        self::assertStringContainsString('name="billingAddress[lastName]"', $html);
        self::assertStringContainsString('name="vatIds[]" violation="/vatIds" value="DE123456789"', $html);

        self::assertStringContainsString('id="shippingAddressaccountType" name="shippingAddress[accountType]" violation="/shippingAddress/accountType"', $html);
        self::assertStringContainsString('id="shippingAddresspersonalSalutation" name="shippingAddress[salutationId]" violation="/shippingAddress/salutationId" value="sal-mrs"', $html);
        self::assertStringContainsString('id="shippingAddresspersonalTitle" name="shippingAddress[title]" violation="/shippingAddress/title" value="Prof."', $html);
        self::assertStringContainsString('name="billingAddress[company]" violation="/billingAddress/company" value="Acme GmbH" required', $html);
        self::assertStringContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="" required', $html);
        self::assertStringNotContainsString('name="shippingAddress[vatIds][]"', $html);
    }

    public function testRegisterShowsOptionalCompanyAndDepartmentOnlyOnShippingWhenAccountTypeSelectionIsOff(): void
    {
        $html = $this->renderRegister(new RequestDataBag(), showAccountTypeSelection: false);

        self::assertStringNotContainsString('name="accountType"', $html);
        self::assertStringNotContainsString('name="billingAddress[company]"', $html);
        self::assertStringNotContainsString('name="billingAddress[department]"', $html);
        self::assertStringNotContainsString('name="vatIds[]"', $html);

        self::assertStringNotContainsString('name="shippingAddress[accountType]"', $html);
        self::assertStringContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="">', $html);
        self::assertStringNotContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="" required', $html);
        self::assertStringContainsString('name="shippingAddress[department]"', $html);
        self::assertStringNotContainsString('name="shippingAddress[vatIds][]"', $html);
    }

    private function renderRegister(RequestDataBag $data, bool $showAccountTypeSelection = true): string
    {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => '<twig:ViewsTheme:Account:Register :data="data" />',
            'stub/FormHandler.html.twig' => '<form>{% block content %}{% endblock %}</form>',
            'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
            'stub/Button.html.twig' => '<button></button>',
            'stub/Noop.html.twig' => '',
            'stub/FormSelect.html.twig' => '{% props id = "", name = "", value = "", violationPath = "" %}<select id="{{ id }}" name="{{ name }}" violation="{{ violationPath }}" value="{{ value }}"></select>',
            'stub/FormInput.html.twig' => '{% props id = "", name = "", value = "", violationPath = "", validationRules = null %}<input id="{{ id }}" name="{{ name }}" violation="{{ violationPath }}" value="{{ value }}"{% if validationRules and "required" in validationRules %} required{% endif %}>',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('path', static fn (string $name): string => '/' . $name));
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => match ($key) {
                'core.loginRegistration.showAccountTypeSelection' => $showAccountTypeSelection,
                'core.loginRegistration.showSalutation',
                'core.loginRegistration.showTitleField' => true,
                'core.loginRegistration.passwordMinLength' => 0,
                default => false,
            },
        );
        $twig->addFunction(new TwigFunction('config', static fn (string $key): mixed => $config->get($key)));
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $accessor = new SalesChannelContextAccessor(new RequestStack());
        $requests = new RequestStack();

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Account:Register' => static fn (): Register => new Register($config, $accessor, $translator, $requests),
            'ViewsTheme:Address:Input:AccountType' => static fn (): AccountType => new AccountType($config, $accessor, $translator, $requests),
            'ViewsTheme:Address:Input:Company' => static fn (): Company => new Company($requests),
            'ViewsTheme:Address:Input:Salutation' => static fn (): Salutation => new Salutation($config, $accessor, $requests),
            'ViewsTheme:Address:Input:Title' => static fn (): Title => new Title($config, $accessor, $requests),
            'ViewsTheme:Address:Input:Name' => static fn (): Name => new Name($requests),
        ]);

        $classMeta = static fn (string $key, string $class, string $template): array => [
            'key' => $key,
            'service_id' => $class,
            'class' => $class,
            'template' => $template,
            'expose_public_props' => true,
            'attributes_var' => 'attributes',
            'post_mount' => ['postMount'],
        ];

        $map = [
            'ViewsTheme:Account:Register' => $classMeta('ViewsTheme:Account:Register', Register::class, '@ViewsTheme/components/Account/Register.html.twig'),
            'ViewsTheme:Account:Form:Personal' => ['key' => 'ViewsTheme:Account:Form:Personal', 'template' => '@ViewsTheme/components/Account/Form/Personal.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Input:AccountType' => $classMeta('ViewsTheme:Address:Input:AccountType', AccountType::class, '@ViewsTheme/components/Address/Input/AccountType.html.twig'),
            'ViewsTheme:Address:Input:Company' => $classMeta('ViewsTheme:Address:Input:Company', Company::class, '@ViewsTheme/components/Address/Input/Company.html.twig'),
            'ViewsTheme:Address:Input:Salutation' => $classMeta('ViewsTheme:Address:Input:Salutation', Salutation::class, '@ViewsTheme/components/Address/Input/Salutation.html.twig'),
            'ViewsTheme:Address:Input:Title' => $classMeta('ViewsTheme:Address:Input:Title', Title::class, '@ViewsTheme/components/Address/Input/Title.html.twig'),
            'ViewsTheme:Address:Input:Name' => $classMeta('ViewsTheme:Address:Input:Name', Name::class, '@ViewsTheme/components/Address/Input/Name.html.twig'),
            'ViewsTheme:Form:Toggle' => ['key' => 'ViewsTheme:Form:Toggle', 'template' => '@ViewsTheme/components/Form/Toggle.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Handler' => ['key' => 'ViewsTheme:Form:Handler', 'template' => 'stub/FormHandler.html.twig', 'anonymous' => true],
            'ViewsTheme:Grid' => ['key' => 'ViewsTheme:Grid', 'template' => 'stub/Grid.html.twig', 'anonymous' => true],
            'ViewsTheme:Button' => ['key' => 'ViewsTheme:Button', 'template' => 'stub/Button.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Select' => ['key' => 'ViewsTheme:Form:Select', 'template' => 'stub/FormSelect.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Input' => ['key' => 'ViewsTheme:Form:Input', 'template' => 'stub/FormInput.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Switch' => ['key' => 'ViewsTheme:Form:Switch', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Account:Input:Credentials' => ['key' => 'ViewsTheme:Account:Input:Credentials', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Account:Input:Birthday' => ['key' => 'ViewsTheme:Account:Input:Birthday', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Form' => ['key' => 'ViewsTheme:Address:Form', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Captcha' => ['key' => 'ViewsTheme:Captcha', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Privacy:Note' => ['key' => 'ViewsTheme:Privacy:Note', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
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

        return $twig->render('entry.html.twig', ['data' => $data]);
    }

    private function createComponent(int $createDefault): Register
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => match ($key) {
                'core.loginRegistration.createCustomerAccountDefault' => $createDefault,
                'core.loginRegistration.passwordMinLength' => 0,
                default => false,
            }
        );

        return new Register(
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
            $this->createStub(TranslatorInterface::class),
            new RequestStack(),
        );
    }
}
