<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Captcha;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class FormTest extends ComponentRenderTestCase
{
    private bool $privacyCheckbox = true;

    public function testContact(): void
    {
        $html = $this->form('contact');
        self::assertStringContainsString('action="frontend.form.contact.send"', $html);
        self::assertStringContainsString('name="slotId" value="slot"', $html);
        self::assertStringContainsString('name="navigationId" value="nav"', $html);
        self::assertStringNotContainsString('name="entityName"', $html);
        self::assertStringContainsString('account.personalSalutationPlaceholder', $html);
        self::assertStringContainsString('value="salutation"', $html);
        self::assertStringContainsString('autocomplete="tel"', $html);
        self::assertStringContainsString('autocomplete="section-personal given-name"', $html);
        self::assertStringContainsString('autocomplete="section-personal family-name"', $html);
        self::assertStringContainsString('contact.privacyNoticeTextModal', $html);
        $this->required($html, ['salutationId', 'firstName', 'phone', 'subject', 'comment', 'acceptedDataProtection'], ['lastName']);
    }

    public function testNewsletter(): void
    {
        $html = $this->form('newsletter');
        self::assertStringContainsString('action="frontend.form.newsletter.register.handle"', $html);
        self::assertStringContainsString('value="subscribe"', $html);
        self::assertStringContainsString('value="unsubscribe"', $html);
        self::assertStringContainsString('newsletter.formSubmitUnsubscribe', $html);
        self::assertStringNotContainsString('name="slotId"', $html);
        self::assertStringNotContainsString('name="navigationId"', $html);
        $this->required($html, ['option', 'acceptedDataProtection'], ['firstName', 'lastName', 'salutationId']);
    }

    public function testRevocationRequest(): void
    {
        $html = $this->form('revocationRequest', ['navigationId' => 'product-id', 'entityName' => 'product']);
        self::assertStringContainsString('action="frontend.form.revocation.request"', $html);
        self::assertStringContainsString('name="slotId" value="slot"', $html);
        self::assertStringContainsString('name="navigationId" value="product-id"', $html);
        self::assertStringContainsString('name="entityName" value="product"', $html);
        self::assertStringContainsString('revocationRequest.privacyNoticeTextModal', $html);
        self::assertStringNotContainsString('name="acceptedDataProtection"', $html);
        self::assertStringNotContainsString('name="salutationId"', $html);
        $this->required($html, ['firstName', 'contractNumber'], ['lastName', 'comment']);
    }

    public function testConfiguredTitleAndPrivacyWithoutCheckbox(): void
    {
        $this->privacyCheckbox = false;
        $html = $this->form('contact', title: 'Custom heading');
        self::assertStringContainsString('aria-label="Custom heading"', $html);
        self::assertStringContainsString('contact.privacyNoticeInformation', $html);
        self::assertStringNotContainsString('name="acceptedDataProtection"', $html);
    }

    protected function configValue(string $key): mixed
    {
        if ($key === 'core.loginRegistration.requireDataProtectionCheckbox') {
            return $this->privacyCheckbox;
        }

        return in_array($key, [
            'core.basicInformation.firstNameFieldRequired',
            'core.basicInformation.phoneNumberFieldRequired',
        ], true);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
        $twig->addGlobal('shopware', ['navigation' => ['id' => 'nav']]);
        $twig->addGlobal('app', ['request' => new ParameterBag(['errors' => new class {
            public function getViolations(string $path): array
            {
                return $path === '/email' ? [['messageTemplate' => 'VIOLATION::EMAIL', 'propertyPath' => $path]] : [];
            }
        }])]);
    }

    private function form(string $type, array $page = [], ?string $title = null): string
    {
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturn(array_fill_keys(
            ['honeypot', 'basicCaptcha', 'googleReCaptchaV2', 'googleReCaptchaV3'],
            ['isActive' => true, 'config' => ['siteKey' => 'test-key']],
        ));
        $components = [];
        foreach ([
            'Captcha:Honeypot', 'Captcha:Basic', 'Captcha:GoogleReCaptchaV2', 'Captcha:GoogleReCaptchaV3',
            'Cms:Element', 'Cms:Form', 'Cms:Form:Contact', 'Cms:Form:Newsletter', 'Cms:Form:RevocationRequest',
            'Cms:Form:Personal', 'Form:Input', 'Form:Select', 'Form:Textarea', 'Form:Handler', 'Form:Violation',
            'Button', 'Privacy:Note', 'Newsletter:Form:Messages', 'Newsletter:Form:Messages:Sample', 'Alert',
        ] as $name) {
            $components['ViewsTheme:' . $name] = explode(':', $name);
        }

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Cms:Element :block="block" :element="slot"></twig:ViewsTheme:Cms:Element>',
            [
                'block' => [],
                'page' => $page,
                'slot' => [
                    'type' => 'form',
                    'id' => 'slot',
                    'config' => ['type' => ['value' => $type], 'title' => ['value' => $title]],
                    'data' => [['id' => 'salutation', 'translated' => ['displayName' => 'Label']]],
                ],
            ],
            $components,
            classComponents: ['ViewsTheme:Captcha' => [
                'class' => Captcha::class,
                'factory' => static fn () => new Captcha($config, new SalesChannelContextAccessor(new RequestStack())),
                'template' => ['Captcha'],
                'post_mount' => ['postMount'],
            ]],
        );

        self::assertStringContainsString('data-cms-element-id="slot"', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Form:Handler"', $html);
        self::assertStringContainsString('name="shopware_surname_confirm"', $html);
        self::assertStringContainsString('data-basic-captcha="true"', $html);
        self::assertStringContainsString('form-vi-cms-form-slot-basic-captcha-input', $html);
        self::assertStringContainsString('data-google-re-captcha-v2="true"', $html);
        self::assertStringContainsString('data-google-re-captcha-v3="true"', $html);
        self::assertStringContainsString($title ?? $type . '.headline', $html);
        self::assertStringContainsString($type . '.formSubmit', $html);
        self::assertStringContainsString('type="email"', $html);
        self::assertStringContainsString('pattern=".+@.+[.].+"', $html);
        self::assertStringContainsString('autocomplete="email"', $html);
        self::assertStringContainsString('error.VIOLATION::EMAIL', $html);
        self::assertStringContainsString('aria-invalid="true"', $html);
        self::assertStringNotContainsString('data-form-cms-handler', $html);
        $this->required($html, ['email'], []);

        return $html;
    }

    private function required(string $html, array $required, array $optional): void
    {
        foreach (array_merge($required, $optional) as $name) {
            self::assertSame(1, preg_match('/<(?:input|select|textarea)\\b[^>]* name="' . $name . '"[^>]*>/', $html, $matches), $name);
            self::assertSame(in_array($name, $required, true), str_contains($matches[0], ' required'), $name);
        }
    }
}
