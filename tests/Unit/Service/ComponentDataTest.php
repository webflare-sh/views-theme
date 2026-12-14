<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Service;

use Webflare\ViewsTheme\Service\ComponentData;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Validation\DataBag\DataBag;
use Shopware\Core\Framework\Validation\Exception\ConstraintViolationException;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\Salutation\SalutationCollection;
use Shopware\Core\System\Salutation\SalutationEntity;
use Shopware\Storefront\Page\Account\Profile\AccountProfilePage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

final class ComponentDataTest extends TestCase
{
    public function testGetFromArray(): void
    {
        self::assertSame('DE', ComponentData::get(['iso' => 'DE'], 'iso'));
        self::assertNull(ComponentData::get(['iso' => 'DE'], 'missing'));
    }

    public function testGetFromDataBag(): void
    {
        $bag = new DataBag(['email' => 'a@b.c']);

        self::assertSame('a@b.c', ComponentData::get($bag, 'email'));
        self::assertNull(ComponentData::get($bag, 'missing'));
    }

    public function testGetFromEntity(): void
    {
        $country = new CountryEntity();
        $country->setId('id-1');
        $country->setName('Germany');

        self::assertSame('Germany', ComponentData::get($country, 'name'));
        self::assertNull(ComponentData::get($country, 'missing'));
    }

    public function testIsFilled(): void
    {
        self::assertFalse(ComponentData::isFilled(null));
        self::assertFalse(ComponentData::isFilled([]));
        self::assertFalse(ComponentData::isFilled(new DataBag()));
        self::assertTrue(ComponentData::isFilled(['email' => 'a@b.c']));
        self::assertTrue(ComponentData::isFilled(new DataBag(['email' => 'a@b.c'])));
        self::assertTrue(ComponentData::isFilled(new \stdClass()));
    }

    public function testScalar(): void
    {
        self::assertSame('1', ComponentData::scalar(1));
        self::assertSame('x', ComponentData::scalar('x'));
        self::assertNull(ComponentData::scalar(''));
        self::assertNull(ComponentData::scalar(null));
        self::assertNull(ComponentData::scalar([]));
    }

    public function testFieldPrefixed(): void
    {
        $field = ComponentData::field('pre', 'billingAddress', 'AddressCity', 'city', 'Berlin', true, 'address-level2');

        self::assertSame('prebillingAddressAddressCity', $field['id']);
        self::assertSame('billingAddress[city]', $field['name']);
        self::assertSame('Berlin', $field['value']);
        self::assertSame('/billingAddress/city', $field['violationPath']);
        self::assertSame('address-level2', $field['autocomplete']);
    }

    public function testFieldUnprefixed(): void
    {
        $field = ComponentData::field('', '', 'personalBirthday-day', 'birthdayDay', 3, false);

        self::assertSame('personalBirthday-day', $field['id']);
        self::assertSame('birthdayDay', $field['name']);
        self::assertSame('/birthdayDay', $field['violationPath']);
        self::assertArrayNotHasKey('autocomplete', $field);
    }

    public function testFieldUnprefixedNameKeepsIdPrefixAndDropsNameAndViolationPrefix(): void
    {
        $field = ComponentData::field('pre', 'billingAddress', 'personalSalutation', 'salutationId', 'sal-1', false);

        self::assertSame('prebillingAddresspersonalSalutation', $field['id']);
        self::assertSame('salutationId', $field['name']);
        self::assertSame('sal-1', $field['value']);
        self::assertSame('/salutationId', $field['violationPath']);
    }

    public function testPageAccessorsNull(): void
    {
        self::assertNull(ComponentData::pageCountries(null));
        self::assertNull(ComponentData::pageSalutations(new \stdClass()));
    }

    public function testPageSalutationsReturnsAccountProfilePageSalutations(): void
    {
        $salutation = new SalutationEntity();
        $salutation->setId('sal-1');
        $salutations = new SalutationCollection([$salutation]);

        $page = new AccountProfilePage();
        $page->setSalutations($salutations);

        self::assertSame($salutations, ComponentData::pageSalutations($page));
        self::assertNull(ComponentData::pageCountries($page));
    }

    public function testIsEmpty(): void
    {
        self::assertTrue(ComponentData::isEmpty(null));
        self::assertTrue(ComponentData::isEmpty([]));
        self::assertTrue(ComponentData::isEmpty(new DataBag()));
        self::assertFalse(ComponentData::isEmpty(['email' => 'a@b.c']));
        self::assertFalse(ComponentData::isEmpty(new DataBag(['email' => 'a@b.c'])));
        self::assertFalse(ComponentData::isEmpty(new \stdClass()));
    }

    public function testGetBoolean(): void
    {
        self::assertTrue(ComponentData::getBoolean(['createCustomerAccount' => 'true'], 'createCustomerAccount'));
        self::assertTrue(ComponentData::getBoolean(['createCustomerAccount' => '1'], 'createCustomerAccount'));
        self::assertTrue(ComponentData::getBoolean(['createCustomerAccount' => true], 'createCustomerAccount'));
        self::assertFalse(ComponentData::getBoolean(['createCustomerAccount' => '0'], 'createCustomerAccount'));
        self::assertFalse(ComponentData::getBoolean(['email' => 'a@b.c'], 'createCustomerAccount'));
        self::assertFalse(ComponentData::getBoolean(new DataBag(['email' => 'a@b.c']), 'createCustomerAccount'));
        self::assertFalse(ComponentData::getBoolean(null, 'createCustomerAccount'));
    }

    public function testFormViolations(): void
    {
        $current = new \stdClass();
        $fromRequest = new \stdClass();
        $request = new Request();
        $request->attributes->set('formViolations', $fromRequest);

        self::assertSame($current, ComponentData::formViolations($current, $request));
        self::assertSame($fromRequest, ComponentData::formViolations(null, $request));
        self::assertNull(ComponentData::formViolations(null, new Request()));
        self::assertNull(ComponentData::formViolations(null, null));
    }

    public function testResolveViolationPathMatchesAddressUnprefixedAndPrefixed(): void
    {
        $unprefixed = $this->createViolations(['/zipcode']);
        self::assertSame('/zipcode', ComponentData::resolveViolationPath($unprefixed, 'address', 'zipcode'));

        $prefixed = $this->createViolations(['/address/zipcode']);
        self::assertSame('/address/zipcode', ComponentData::resolveViolationPath($prefixed, 'address', 'zipcode'));

        $both = $this->createViolations(['/zipcode', '/address/zipcode']);
        self::assertSame('/address/zipcode', ComponentData::resolveViolationPath($both, 'address', 'zipcode'));

        self::assertSame('/address/zipcode', ComponentData::resolveViolationPath(null, 'address', 'zipcode'));
    }

    public function testResolveViolationPathKeepsShippingDistinctFromTopLevelAndBilling(): void
    {
        $billingAndTop = $this->createViolations(['/firstName', '/billingAddress/firstName', '/billingAddress/zipcode']);

        self::assertSame('/billingAddress/firstName', ComponentData::resolveViolationPath($billingAndTop, 'billingAddress', 'firstName'));
        self::assertSame('/shippingAddress/firstName', ComponentData::resolveViolationPath($billingAndTop, 'shippingAddress', 'firstName'));
        self::assertSame('/shippingAddress/zipcode', ComponentData::resolveViolationPath($billingAndTop, 'shippingAddress', 'zipcode'));

        $shippingOnly = $this->createViolations(['/shippingAddress/zipcode']);
        self::assertSame('/shippingAddress/zipcode', ComponentData::resolveViolationPath($shippingOnly, 'shippingAddress', 'zipcode'));
        self::assertSame('/billingAddress/zipcode', ComponentData::resolveViolationPath($shippingOnly, 'billingAddress', 'zipcode'));
    }

    public function testResolveViolationPathSupportsUnprefixedNameFields(): void
    {
        $topLevel = $this->createViolations(['/salutationId']);
        self::assertSame('/salutationId', ComponentData::resolveViolationPath($topLevel, 'billingAddress', 'salutationId', false));

        $billingOnly = $this->createViolations(['/billingAddress/salutationId']);
        self::assertSame('/billingAddress/salutationId', ComponentData::resolveViolationPath($billingOnly, 'billingAddress', 'salutationId', false));

        $shippingViolations = $this->createViolations(['/shippingAddress/salutationId']);
        self::assertSame('/salutationId', ComponentData::resolveViolationPath($shippingViolations, 'billingAddress', 'salutationId', false));
    }

    public function testFieldResolvesViolationPathWhenViolationsPassed(): void
    {
        $violations = $this->createViolations(['/zipcode']);
        $field = ComponentData::field('', 'address', 'AddressZipcode', 'zipcode', 'BAD', true, 'postal-code', $violations);

        self::assertSame('address[zipcode]', $field['name']);
        self::assertSame('/zipcode', $field['violationPath']);
    }

    public function testInputDataReadsPresentKeysIncludingEmptyStrings(): void
    {
        $violations = $this->createViolations(['/zipcode'], ['zipcode' => '', 'city' => 'Berlin']);

        self::assertSame('', ComponentData::inputData($violations, 'zipcode'));
        self::assertSame('Berlin', ComponentData::inputData($violations, 'city'));
        self::assertNull(ComponentData::inputData($violations, 'missing'));
        self::assertNull(ComponentData::inputData(null, 'zipcode'));
    }

    /**
     * @param list<string> $paths
     * @param array<string, mixed> $inputData
     */
    private function createViolations(array $paths, array $inputData = []): ConstraintViolationException
    {
        $list = new ConstraintViolationList();
        foreach ($paths as $path) {
            $list->add(new ConstraintViolation('Invalid', 'Invalid', [], null, $path, null));
        }

        return new ConstraintViolationException($list, $inputData);
    }
}
