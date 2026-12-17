<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Captcha;

use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class TemplatesTest extends ComponentRenderTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $config = [];

    public function testHoneypotKeepsTheCoreField(): void
    {
        $html = $this->renderCaptcha('<twig:ViewsTheme:Captcha:Honeypot />', [
            'ViewsTheme:Captcha:Honeypot' => ['Captcha', 'Honeypot'],
        ]);

        self::assertMatchesRegularExpression(
            '/<div\b[^>]*\bclass="[^"]*\bshopware_surname_confirm\b[^"]*"/',
            $html,
        );
        self::assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bname="shopware_surname_confirm")(?=[^>]*\bclass="[^"]*\bd-none\b)(?=[^>]*\btabindex="-1")[^>]*>/',
            $html,
        );
        self::assertStringContainsString('autocomplete="new-password"', $html);
        self::assertStringContainsString('autocapitalize="off"', $html);
        self::assertStringContainsString('spellcheck="false"', $html);
        self::assertStringContainsString('autocorrect="off"', $html);
    }

    public function testGoogleV2KeepsThePluginHooksAndTheConsentMessage(): void
    {
        $this->config['core.basicInformation.activeCaptchasV2.googleReCaptchaV2.config.siteKey'] = 'site-v2';
        $this->config['core.basicInformation.activeCaptchasV2.googleReCaptchaV2.config.invisible'] = true;

        $html = $this->renderCaptcha(
            '<twig:ViewsTheme:Captcha:Legacy type="googleReCaptchaV2" formId="form-42" />',
            $this->captchaMap(),
        );

        self::assertStringContainsString('captcha-google-re-captcha-v2', $html);
        self::assertStringContainsString('data-google-re-captcha-v2="true"', $html);
        self::assertStringContainsString('site-v2', $html);
        self::assertMatchesRegularExpression('/"invisible"\s*:\s*true/', html_entity_decode($html));
        self::assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\btype="hidden")(?=[^>]*\bclass="grecaptcha-v2-input\b)(?=[^>]*\bname="_grecaptcha_v2")[^>]*>/',
            $html,
        );
        self::assertStringContainsString('data-validation="grecaptcha"', $html);
        self::assertStringContainsString('data-validate-hidden="true"', $html);
        self::assertStringContainsString('aria-describedby="form-42-grecaptcha-v2-feedback"', $html);
        self::assertStringContainsString('grecaptcha-v2-container', $html);
        self::assertStringContainsString('data-protection-information grecaptcha-protection-information', $html);
        self::assertStringContainsString('captcha.googleReCaptcha.dataProtectionInformation', $html);
        self::assertStringContainsString('data-captcha-consent-message', $html);
        self::assertStringContainsString('hidden', $html);
        self::assertStringContainsString('error.VIOLATION::RECAPTCHA_COOKIE_REQUIRED', $html);
        self::assertStringNotContainsString('@Storefront', $html);
    }

    public function testInvisibleV2OmitsTheProtectionNoteWhenV3IsActive(): void
    {
        $this->config['core.basicInformation.activeCaptchasV2.googleReCaptchaV2.config.invisible'] = true;
        $this->config['core.basicInformation.activeCaptchasV2.googleReCaptchaV3.isActive'] = true;

        $html = $this->renderCaptcha(
            '<twig:ViewsTheme:Captcha:Legacy type="googleReCaptchaV2" formId="form-42" />',
            $this->captchaMap(),
        );

        self::assertStringNotContainsString('captcha.googleReCaptcha.dataProtectionInformation', $html);
        self::assertStringContainsString('data-captcha-consent-message', $html);
    }

    public function testGoogleV3KeepsThePluginHooks(): void
    {
        $html = $this->renderCaptcha(
            '<twig:ViewsTheme:Captcha:GoogleReCaptchaV3 formId="form-7" siteKey="site-v3" />',
            [
                'ViewsTheme:Captcha:GoogleReCaptchaV3' => ['Captcha', 'GoogleReCaptchaV3'],
            ],
        );

        self::assertStringContainsString('captcha-google-re-captcha-v3', $html);
        self::assertStringContainsString('data-google-re-captcha-v3="true"', $html);
        self::assertStringContainsString('site-v3', $html);
        self::assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bclass="grecaptcha_v3-input\b)(?=[^>]*\bname="_grecaptcha_v3")[^>]*>/',
            $html,
        );
        self::assertStringContainsString('aria-describedby="form-7-grecaptcha-v3-feedback"', $html);
        self::assertStringContainsString('captcha.googleReCaptcha.dataProtectionInformation', $html);
        self::assertStringContainsString('data-captcha-consent-message', $html);
        self::assertStringContainsString('error.VIOLATION::RECAPTCHA_COOKIE_REQUIRED', $html);
    }

    public function testLegacyHoneypotRendersTheThemeComponent(): void
    {
        $html = $this->renderCaptcha(
            '<twig:ViewsTheme:Captcha:Legacy type="honeypot" formId="form-1" />',
            $this->captchaMap(),
        );

        self::assertStringContainsString('name="shopware_surname_confirm"', $html);
        self::assertStringNotContainsString('storefront/component/captcha', $html);
    }

    public function testLegacyRendersNothingForAnUnknownType(): void
    {
        $html = $this->renderCaptcha(
            '<twig:ViewsTheme:Captcha:Legacy type="customCaptcha" formId="form-1" />',
            $this->captchaMap(),
        );

        self::assertSame('', trim($html));
    }

    public function testLegacyTemplateDoesNotIncludeStorefrontCaptchaTemplates(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 6) . '/src/Resources/views/components/Captcha/Legacy.html.twig');

        self::assertStringNotContainsString('@Storefront', $source);
        self::assertStringNotContainsString('sw_include', $source);
        self::assertStringContainsString('ViewsTheme:Captcha:Honeypot', $source);
        self::assertStringContainsString('ViewsTheme:Captcha:Basic', $source);
        self::assertStringContainsString('ViewsTheme:Captcha:GoogleReCaptchaV2', $source);
        self::assertStringContainsString('ViewsTheme:Captcha:GoogleReCaptchaV3', $source);
    }

    /**
     * @param array<string, list<string>> $components
     */
    private function renderCaptcha(string $template, array $components): string
    {
        return $this->renderComponent($template, [], $components);
    }

    /**
     * @return array<string, list<string>>
     */
    private function captchaMap(): array
    {
        return [
            'ViewsTheme:Captcha:Legacy' => ['Captcha', 'Legacy'],
            'ViewsTheme:Captcha:Honeypot' => ['Captcha', 'Honeypot'],
            'ViewsTheme:Captcha:GoogleReCaptchaV2' => ['Captcha', 'GoogleReCaptchaV2'],
            'ViewsTheme:Captcha:GoogleReCaptchaV3' => ['Captcha', 'GoogleReCaptchaV3'],
        ];
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/route/' . $route));
    }

    protected function configValue(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }
}
