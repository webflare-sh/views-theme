<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Form;

use Shopware\Core\Framework\Validation\Exception\ConstraintViolationException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class ViolationTest extends ComponentRenderTestCase
{
    public function testUsesTheViolationSnippetAndThePathFieldName(): void
    {
        $html = $this->renderViolations(new ConstraintViolationList([
            $this->violation('VIOLATION::IS_BLANK', 'ignored-code', '/billingAddress/street', ['%count%' => 2]),
        ]), '/billingAddress/street');

        self::assertStringContainsString('class="vi-form-violation invalid-feedback"', $html);
        self::assertStringContainsString('error.VIOLATION::IS_BLANK[%field%=Street|%count%=2]', $html);
        self::assertStringNotContainsString('ignored-code', $html);
    }

    public function testFallsBackToTheErrorCodeSnippet(): void
    {
        $html = $this->renderViolations(new ConstraintViolationList([
            $this->violation('This value should not be blank.', 'IS_BLANK_CODE', '/email'),
        ]), '/email');

        self::assertStringContainsString('error.IS_BLANK_CODE[%field%=Email]', $html);
        self::assertStringNotContainsString('VIOLATION::', $html);
    }

    public function testViolationLabelReplacesThePathFieldName(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Form:Violation :formViolations="formViolations" violationPath="/vatIds" violationLabel="VAT ID" />',
            [
                'formViolations' => new ConstraintViolationException(new ConstraintViolationList([
                    $this->violation('VIOLATION::VAT_ID_FORMAT_NOT_CORRECT', 'code', '/vatIds'),
                ]), []),
            ],
            ['ViewsTheme:Form:Violation' => ['Form', 'Violation']],
        );

        self::assertStringContainsString('error.VIOLATION::VAT_ID_FORMAT_NOT_CORRECT[%field%=VAT ID]', $html);
    }

    public function testViolationParametersOverrideTheFieldPlaceholder(): void
    {
        $html = $this->renderViolations(new ConstraintViolationList([
            $this->violation('VIOLATION::IS_BLANK', 'code', '/email', ['%field%' => 'E-mail']),
        ]), '/email');

        self::assertStringContainsString('[%field%=E-mail]', $html);
        self::assertStringNotContainsString('[%field%=Email]', $html);
    }

    public function testRendersOneMessagePerMatchingViolation(): void
    {
        $html = $this->renderViolations(new ConstraintViolationList([
            $this->violation('VIOLATION::IS_BLANK', 'code', '/email'),
            $this->violation('Too short.', 'TOO_SHORT', '/city'),
            $this->violation('Too short.', 'TOO_SHORT', '/email'),
        ]), '/email');

        self::assertSame(2, substr_count($html, 'class="vi-form-violation invalid-feedback"'));
        self::assertStringContainsString('error.VIOLATION::IS_BLANK', $html);
        self::assertStringContainsString('error.TOO_SHORT', $html);
        self::assertStringNotContainsString('/city', $html);
    }

    public function testRendersNothingWithoutAMatchingViolation(): void
    {
        $html = $this->renderViolations(new ConstraintViolationList([
            $this->violation('VIOLATION::IS_BLANK', 'code', '/city'),
        ]), '/email');

        self::assertSame('', trim($html));
    }

    public function testInputRendersTheViolationInItsFeedback(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Form:Input id="email" name="email" violationPath="/email" :formViolations="formViolations" />',
            [
                'formViolations' => new ConstraintViolationException(new ConstraintViolationList([
                    $this->violation('VIOLATION::IS_BLANK', 'code', '/email'),
                ]), []),
            ],
            [
                'ViewsTheme:Form:Input' => ['Form', 'Input'],
                'ViewsTheme:Form:Violation' => ['Form', 'Violation'],
            ],
        );

        self::assertMatchesRegularExpression('/<input\b[^>]*\bis-invalid\b/', $html);
        self::assertStringContainsString('error.VIOLATION::IS_BLANK[%field%=Email]', $html);
        self::assertStringContainsString('form-field-feedback', $html);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function violation(string $messageTemplate, string $code, string $path, array $parameters = []): ConstraintViolation
    {
        return new ConstraintViolation('Invalid', $messageTemplate, $parameters, null, $path, null, null, $code);
    }

    private function renderViolations(ConstraintViolationList $violations, string $path): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Form:Violation :formViolations="formViolations" violationPath="' . $path . '" />',
            ['formViolations' => new ConstraintViolationException($violations, [])],
            ['ViewsTheme:Form:Violation' => ['Form', 'Violation']],
        );
    }

    protected function translate(string $value, array $parameters = []): string
    {
        if ($parameters === []) {
            return $value;
        }

        $parts = [];
        foreach ($parameters as $key => $parameter) {
            $parts[] = $key . '=' . (is_scalar($parameter) ? (string) $parameter : 'x');
        }

        return $value . '[' . implode('|', $parts) . ']';
    }
}
