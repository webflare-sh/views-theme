<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\Framework\Validation\Exception\ConstraintViolationException;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Country;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Name;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Postal;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Street;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class AddressViolationsTest extends ComponentRenderTestCase
{
    public function testPostalResolvesUnprefixedAddressViolationAndRefillsZipcodeFromInputData(): void
    {
        $address = new CustomerAddressEntity();
        $address->setZipcode('10115');
        $address->setCity('Berlin');

        $violations = $this->createViolations(['/zipcode'], ['zipcode' => 'INVALID', 'city' => 'Munich']);

        $postal = new Postal(
            $this->createStub(SystemConfigService::class),
            new SalesChannelContextAccessor(new RequestStack()),
            new RequestStack(),
        );
        $postal->prefix = 'address';
        $postal->data = $address;
        $postal->formViolations = $violations;
        $postal->postMount([]);

        self::assertSame('/zipcode', $postal->fields['zipcode']['violationPath']);
        self::assertSame('INVALID', $postal->fields['zipcode']['value']);
        self::assertSame('/address/city', $postal->fields['city']['violationPath']);
    }

    public function testPostalPreservesEmptySubmittedZipcodeFromInputData(): void
    {
        $address = new CustomerAddressEntity();
        $address->setZipcode('10115');
        $address->setCity('Berlin');

        $violations = $this->createViolations(['/zipcode'], ['zipcode' => '']);

        $postal = new Postal(
            $this->createStub(SystemConfigService::class),
            new SalesChannelContextAccessor(new RequestStack()),
            new RequestStack(),
        );
        $postal->prefix = 'address';
        $postal->data = $address;
        $postal->formViolations = $violations;
        $postal->postMount([]);

        self::assertSame('', $postal->fields['zipcode']['value']);
    }

    public function testNameResolvesAddressViolationWithoutLeakingIntoShipping(): void
    {
        $violations = $this->createViolations(['/firstName', '/billingAddress/firstName']);

        $addressName = new Name(new RequestStack());
        $addressName->prefix = 'address';
        $addressName->formViolations = $violations;
        $addressName->postMount([]);
        self::assertSame('/firstName', $addressName->firstName['violationPath']);

        $billingName = new Name(new RequestStack());
        $billingName->prefix = 'billingAddress';
        $billingName->formViolations = $violations;
        $billingName->postMount([]);
        self::assertSame('/billingAddress/firstName', $billingName->firstName['violationPath']);

        $shippingName = new Name(new RequestStack());
        $shippingName->prefix = 'shippingAddress';
        $shippingName->formViolations = $violations;
        $shippingName->postMount([]);
        self::assertSame('/shippingAddress/firstName', $shippingName->firstName['violationPath']);
    }

    public function testStreetAndCountryResolveUnprefixedAddressViolations(): void
    {
        $violations = $this->createViolations(['/street', '/countryId', '/countryStateId']);

        $street = new Street(
            $this->createStub(SystemConfigService::class),
            new SalesChannelContextAccessor(new RequestStack()),
            new RequestStack(),
        );
        $street->prefix = 'address';
        $street->formViolations = $violations;
        $street->postMount([]);
        self::assertSame('/street', $street->fields['street']['violationPath']);

        $country = new Country(
            new SalesChannelContextAccessor(new RequestStack()),
            $this->createStub(TranslatorInterface::class),
            new RequestStack(),
        );
        $country->prefix = 'address';
        $country->formViolations = $violations;
        $country->postMount([]);
        self::assertSame('/countryId', $country->field['violationPath']);
        self::assertSame('/countryStateId', $country->state['violationPath']);
    }

    public function testAddressbookFormRefillsRepostedDataOnEditViolationAndKeepsCreateWithoutFakeId(): void
    {
        $saved = new CustomerAddressEntity();
        $saved->setId('addr-1');
        $saved->setFirstName('OldFirst');
        $saved->setStreet('Old Street 1');
        $saved->setZipcode('10115');

        $editViolations = $this->createViolations(['/zipcode'], [
            'id' => 'addr-1',
            'firstName' => 'NewFirst',
            'street' => 'New Street 99',
            'zipcode' => 'BAD',
            'countryStateId' => 'state-by',
        ]);

        $editResult = $this->renderAddressbookForm($saved, $editViolations);
        self::assertSame('addr-1', $editResult['id']);
        self::assertSame('NewFirst', $editResult['firstName']);
        self::assertSame('New Street 99', $editResult['street']);
        self::assertSame('BAD', $editResult['zipcode']);
        self::assertSame('state-by', $editResult['countryStateId']);

        $createBag = new RequestDataBag([
            'firstName' => 'CreateFirst',
            'zipcode' => 'BAD-CREATE',
        ]);
        $createViolations = $this->createViolations(['/zipcode'], [
            'id' => 'generated-random-uuid',
            'firstName' => 'CreateFirst',
            'zipcode' => 'BAD-CREATE',
        ]);

        $createResult = $this->renderAddressbookForm($createBag, $createViolations);
        self::assertNull($createResult['id']);
        self::assertSame('CreateFirst', $createResult['firstName']);
        self::assertSame('BAD-CREATE', $createResult['zipcode']);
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

    /**
     * @return array<string, mixed>
     */
    private function renderAddressbookForm(mixed $data, ?ConstraintViolationException $formViolations): array
    {
        $editorCapture = '{% props data = null %}'
            . '{{ { id: data.id|default(null), firstName: data.firstName|default(data.get is defined ? data.get("firstName") : null), street: data.street|default(data.get is defined ? data.get("street") : null), zipcode: data.zipcode|default(data.get is defined ? data.get("zipcode") : null), countryStateId: data.countryStateId|default(data.get is defined ? data.get("countryStateId") : null) }|json_encode|raw }}';

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Account:Addressbook:Form title="Edit" action="/save" :data="data" :formViolations="formViolations" />',
            ['data' => $data, 'formViolations' => $formViolations],
            [
                'ViewsTheme:Account:Addressbook:Form' => ['Account', 'Addressbook', 'Form'],
                'ViewsTheme:Account:Heading' => 'stub_heading.html.twig',
                'ViewsTheme:Address:Editor' => 'stub_editor.html.twig',
            ],
            templates: [
                'stub_heading.html.twig' => '',
                'stub_editor.html.twig' => $editorCapture,
            ],
        );

        preg_match('/\{.*\}/s', $html, $matches);
        self::assertNotEmpty($matches, 'Expected captured editor payload JSON in: ' . $html);

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($matches[0], true, 512, \JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
