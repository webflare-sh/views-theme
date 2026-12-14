import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

class FakeClassList {
    constructor(initial = []) {
        this._set = new Set(initial)
    }

    toggle(name, force) {
        if (force === undefined) {
            if (this._set.has(name)) {
                this._set.delete(name)
                return false
            }
            this._set.add(name)
            return true
        }
        if (force) {
            this._set.add(name)
            return true
        }
        this._set.delete(name)
        return false
    }

    contains(name) {
        return this._set.has(name)
    }
}

class FakeElement {
    constructor(tagName) {
        this.tagName = tagName.toUpperCase()
        this.attributes = new Map()
        this.classList = new FakeClassList()
        this.children = []
        this.parentElement = null
        this.hidden = false
        this.inert = false
        this.dataset = {}
        this._listeners = new Map()
    }

    setAttribute(name, value) {
        this.attributes.set(name, String(value))
    }

    getAttribute(name) {
        return this.attributes.has(name) ? this.attributes.get(name) : null
    }

    hasAttribute(name) {
        return this.attributes.has(name)
    }

    removeAttribute(name) {
        this.attributes.delete(name)
    }

    append(...nodes) {
        for (const node of nodes) {
            node.parentElement = this
            this.children.push(node)
        }
    }

    replaceChildren(...nodes) {
        this.children = []
        this.append(...nodes)
    }

    addEventListener(type, fn) {
        const list = this._listeners.get(type) ?? []
        list.push(fn)
        this._listeners.set(type, list)
    }

    removeEventListener(type, fn) {
        const list = this._listeners.get(type)
        if (list) {
            this._listeners.set(type, list.filter((item) => item !== fn))
        }
    }

    dispatch(type) {
        const event = { type, target: this }
        for (const fn of this._listeners.get(type) ?? []) {
            fn(event)
        }
    }
}

class FakeOptionElement extends FakeElement {
    constructor({ value = '', label = '', selected = false, disabled = false, dataset = {} } = {}) {
        super('option')
        this.value = value
        this.textContent = label
        this.selected = selected
        this.disabled = disabled
        this.dataset = { ...dataset }
    }
}

class FakeSelectElement extends FakeElement {
    constructor({ name = '', options = [] } = {}) {
        super('select')
        this.name = name
        this.required = false
        this.disabled = false
        for (const opt of options) {
            this.append(opt instanceof FakeOptionElement ? opt : new FakeOptionElement(opt))
        }
    }

    get options() {
        return this.children
    }

    get selectedOptions() {
        const explicit = this.children.find((opt) => opt.selected)
        if (explicit) {
            return [explicit]
        }
        const firstEnabled = this.children.find((opt) => !opt.disabled) ?? this.children[0]
        return firstEnabled ? [firstEnabled] : []
    }

    get value() {
        return this.selectedOptions[0]?.value ?? ''
    }

    set value(next) {
        for (const opt of this.children) {
            opt.selected = opt.value === next
        }
    }

    querySelector(selector) {
        if (selector === 'option[value=""]') {
            return this.children.find((opt) => opt.value === '') ?? null
        }
        return null
    }
}

class FakeInputElement extends FakeElement {
    constructor({ name = '' } = {}) {
        super('input')
        this.name = name
        this.required = false
        this.disabled = false
        this.value = ''
        this.selectionStart = 0
        this.selectionEnd = 0
    }

    setSelectionRange(start, end) {
        this.selectionStart = start
        this.selectionEnd = end
    }

    checkValidity() {
        if (this.disabled) {
            return true
        }
        if (this.required && this.value === '') {
            return false
        }
        const pattern = this.getAttribute('pattern')
        if (pattern && this.value !== '') {
            return new RegExp(`^(?:${pattern})$`, 'v').test(this.value)
        }
        return true
    }
}

function createFixture({
    countries = [],
    selectedCountry = '',
    prefix = 'address',
    withVat = false,
} = {}) {
    const fieldName = (key) => (prefix ? `${prefix}[${key}]` : key)
    const vatName = prefix === '' || prefix === 'billingAddress' ? 'vatIds[]' : `${prefix}[vatIds][]`

    const countrySelect = new FakeSelectElement({
        name: fieldName('countryId'),
        options: countries.map((country) => new FakeOptionElement({
            value: country.id,
            label: country.label ?? country.id,
            selected: country.id === selectedCountry,
            dataset: {
                zipRequired: String(!!country.zipRequired),
                zipcodePattern: country.zipPattern ?? '',
                checkZipcodePattern: String(!!country.checkZipPattern),
                stateRequired: String(!!country.stateRequired),
                vatRequired: String(!!country.vatRequired),
                vatIdPattern: country.vatPattern ?? '',
                checkVatIdPattern: String(!!country.checkVatPattern),
                stateDisplayed: String(!!country.stateDisplayed),
            },
        })),
    })

    const stateSelect = new FakeSelectElement({
        name: fieldName('countryStateId'),
        options: [new FakeOptionElement({ value: '', label: 'Select state...', selected: true })],
    })

    const zipInput = new FakeInputElement({ name: fieldName('zipcode') })
    const vatInput = withVat ? new FakeInputElement({ name: vatName }) : null

    const countryHost = new FakeElement('div')
    countryHost.append(countrySelect)

    const stateHost = new FakeElement('div')
    stateHost.append(stateSelect)

    const namedControls = new Map([
        [countrySelect.name, countrySelect],
        [stateSelect.name, stateSelect],
        [zipInput.name, zipInput],
    ])
    if (vatInput) {
        namedControls.set(vatInput.name, vatInput)
    }

    const form = {
        elements: {
            namedItem(name) {
                return namedControls.get(name) ?? null
            },
        },
    }

    const root = new FakeElement('div')
    root.append(countryHost, stateHost)
    root.closest = (selector) => (selector === 'form' ? form : null)
    root.querySelectorAll = (selector) => (selector === 'select' ? [countrySelect, stateSelect] : [])

    return { root, countryHost, stateHost, countrySelect, stateSelect, zipInput, vatInput }
}

function flushMicrotasks() {
    return new Promise((resolve) => setTimeout(resolve, 0))
}

describe('Address:Input:Country', () => {
    let AddressInputCountry
    let statesByCountry

    beforeEach(async () => {
        statesByCountry = new Map()

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.HTMLSelectElement = FakeSelectElement
        globalThis.HTMLInputElement = FakeInputElement
        globalThis.HTMLTextAreaElement = class FakeTextAreaElement extends FakeElement {}
        globalThis.HTMLButtonElement = class FakeButtonElement extends FakeElement {}
        globalThis.window = {
            location: new URL('https://shop.test/account/address/1'),
        }
        globalThis.document = {
            createElement(tag) {
                if (tag === 'option') {
                    return new FakeOptionElement()
                }
                return new FakeElement(tag)
            },
        }
        globalThis.fetch = async (url) => {
            const parsed = new URL(String(url))
            const countryId = parsed.searchParams.get('countryId')
            const states = statesByCountry.get(countryId) ?? []
            return {
                ok: true,
                status: 200,
                json: async () => ({ states }),
            }
        }

        const mod = await import('../../../src/Resources/views/components/Address/Input/Country.js')
        AddressInputCountry = mod.default
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.HTMLSelectElement
        delete globalThis.HTMLInputElement
        delete globalThis.HTMLTextAreaElement
        delete globalThis.HTMLButtonElement
        delete globalThis.window
        delete globalThis.document
        delete globalThis.fetch
    })

    it('selects initialStateId once on initial fill and clears it on later country changes', async () => {
        statesByCountry.set('de', [
            { id: 'st-be', translated: { name: 'Berlin' } },
            { id: 'st-by', translated: { name: 'Bavaria' } },
        ])
        statesByCountry.set('us', [
            { id: 'st-ca', translated: { name: 'California' } },
        ])

        const fixture = createFixture({
            selectedCountry: 'de',
            countries: [
                { id: 'de', stateDisplayed: true, stateRequired: false },
                { id: 'us', stateDisplayed: true, stateRequired: true },
            ],
        })

        const component = new AddressInputCountry(fixture.root, {
            countryDataUrl: '/country/country-state-data',
            initialStateId: 'st-by',
        })
        component.init()
        await flushMicrotasks()

        assert.equal(fixture.stateSelect.value, 'st-by')
        assert.equal(fixture.stateHost.hidden, false)
        assert.equal(fixture.stateSelect.disabled, false)

        // Switching to another country clears the selection to placeholder
        fixture.countrySelect.value = 'us'
        fixture.countrySelect.dispatch('change')
        await flushMicrotasks()

        assert.equal(fixture.stateSelect.value, '')
        assert.equal(fixture.stateSelect.options[0].selected, true)
        assert.equal(fixture.stateSelect.options[0].disabled, true)

        // Switching back to the initial country must NOT reselect initialStateId
        fixture.countrySelect.value = 'de'
        fixture.countrySelect.dispatch('change')
        await flushMicrotasks()

        assert.equal(fixture.stateSelect.value, '')
        assert.equal(fixture.stateSelect.options[0].selected, true)
        assert.equal(fixture.stateSelect.options[0].disabled, false)

        component.destroy()
    })

    it('keeps placeholder selected when initialStateId does not exist for the selected country', async () => {
        statesByCountry.set('us', [
            { id: 'st-ca', translated: { name: 'California' } },
            { id: 'st-ny', translated: { name: 'New York' } },
        ])

        const fixture = createFixture({
            selectedCountry: 'us',
            countries: [
                { id: 'us', stateDisplayed: true, stateRequired: true },
            ],
        })

        const component = new AddressInputCountry(fixture.root, {
            countryDataUrl: '/country/country-state-data',
            initialStateId: 'st-unknown',
        })
        component.init()
        await flushMicrotasks()

        assert.equal(fixture.stateSelect.value, '')
        assert.equal(fixture.stateSelect.options[0].selected, true)
        assert.equal(fixture.stateSelect.options[0].disabled, true)
        assert.equal(fixture.stateSelect.required, true)

        component.destroy()
    })

    it('shows and requires state select when forceStateInRegistration is true even if displayStateInRegistration is false', async () => {
        statesByCountry.set('us', [
            { id: 'st-ca', translated: { name: 'California' } },
        ])
        statesByCountry.set('mc', [])
        statesByCountry.set('fr', [
            { id: 'st-idf', translated: { name: 'Ile-de-France' } },
        ])

        const fixture = createFixture({
            selectedCountry: 'us',
            countries: [
                { id: 'us', stateDisplayed: false, stateRequired: true },
                { id: 'mc', stateDisplayed: true, stateRequired: true },
                { id: 'fr', stateDisplayed: false, stateRequired: false },
            ],
        })

        const component = new AddressInputCountry(fixture.root, {
            countryDataUrl: '/country/country-state-data',
            initialStateId: 'st-ca',
        })
        component.init()
        await flushMicrotasks()

        assert.equal(fixture.stateHost.hidden, false)
        assert.equal(fixture.stateSelect.disabled, false)
        assert.equal(fixture.stateSelect.required, true)
        assert.equal(fixture.stateSelect.getAttribute('aria-required'), 'true')
        assert.equal(fixture.stateSelect.options[0].disabled, true)
        assert.equal(fixture.stateSelect.value, 'st-ca')
        assert.equal(fixture.countryHost.classList.contains('g-col-md-3'), true)

        // Country without states hides and disables state select even when required
        fixture.countrySelect.value = 'mc'
        fixture.countrySelect.dispatch('change')
        await flushMicrotasks()

        assert.equal(fixture.stateHost.hidden, true)
        assert.equal(fixture.stateSelect.disabled, true)
        assert.equal(fixture.stateSelect.required, false)
        assert.equal(fixture.stateSelect.options[0].disabled, false)
        assert.equal(fixture.countryHost.classList.contains('g-col-md-6'), true)

        // Country with states but neither display nor force keeps state hidden
        fixture.countrySelect.value = 'fr'
        fixture.countrySelect.dispatch('change')
        await flushMicrotasks()

        assert.equal(fixture.stateHost.hidden, true)
        assert.equal(fixture.stateSelect.disabled, true)
        assert.equal(fixture.stateSelect.required, false)

        component.destroy()
    })

    it('applies and removes postal code and VAT ID patterns on init and country change', () => {
        const fixture = createFixture({
            prefix: 'billingAddress',
            selectedCountry: 'de',
            withVat: true,
            countries: [
                {
                    id: 'de',
                    zipRequired: true,
                    zipPattern: '^[0-9]{5}$',
                    checkZipPattern: true,
                    vatRequired: true,
                    vatPattern: '^DE[0-9]{9}$',
                    checkVatPattern: true,
                },
                {
                    id: 'at',
                    zipRequired: true,
                    zipPattern: '^[0-9]{4}$',
                    checkZipPattern: false,
                    vatRequired: false,
                    vatPattern: '^ATU[0-9]{8}$',
                    checkVatPattern: false,
                },
                {
                    id: 'empty',
                    zipRequired: false,
                    zipPattern: '',
                    checkZipPattern: true,
                    vatRequired: false,
                    vatPattern: '',
                    checkVatPattern: true,
                },
            ],
        })

        const component = new AddressInputCountry(fixture.root, {})
        component.init()

        assert.equal(fixture.zipInput.getAttribute('pattern'), '^[0-9]{5}$')
        assert.equal(fixture.vatInput.getAttribute('pattern'), '^DE[0-9]{9}$')

        fixture.countrySelect.value = 'at'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.zipInput.getAttribute('pattern'), null)
        assert.equal(fixture.vatInput.getAttribute('pattern'), null)

        fixture.countrySelect.value = 'de'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.zipInput.getAttribute('pattern'), '^[0-9]{5}$')
        assert.equal(fixture.vatInput.getAttribute('pattern'), '^DE[0-9]{9}$')

        fixture.countrySelect.value = 'empty'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.zipInput.getAttribute('pattern'), null)
        assert.equal(fixture.vatInput.getAttribute('pattern'), null)

        component.destroy()
    })

    it('keeps server invalid chrome on init and revalidates filled zip and VAT inputs on country change', () => {
        const fixture = createFixture({
            prefix: 'billingAddress',
            selectedCountry: 'de',
            withVat: true,
            countries: [
                {
                    id: 'de',
                    zipPattern: '^[0-9]{5}$',
                    checkZipPattern: true,
                    vatPattern: '^DE[0-9]{9}$',
                    checkVatPattern: true,
                },
                {
                    id: 'at',
                    zipPattern: '^[0-9]{4}$',
                    checkZipPattern: true,
                    vatPattern: '^ATU[0-9]{8}$',
                    checkVatPattern: false,
                },
            ],
        })

        // Simulate server-rendered invalid feedback on a filled input
        fixture.zipInput.value = '10115'
        fixture.zipInput.classList.toggle('is-invalid', true)
        fixture.zipInput.setAttribute('aria-invalid', 'true')

        const component = new AddressInputCountry(fixture.root, {})
        component.init()

        // Must not clear server-rendered invalid state on init
        assert.equal(fixture.zipInput.classList.contains('is-invalid'), true)
        assert.equal(fixture.zipInput.getAttribute('aria-invalid'), 'true')
        // Untouched empty VAT stays neutral
        assert.equal(fixture.vatInput.classList.contains('is-invalid'), false)

        // Switching to Austria (4-digit zip) makes '10115' invalid; empty VAT stays neutral
        fixture.countrySelect.value = 'at'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.zipInput.classList.contains('is-invalid'), true)
        assert.equal(fixture.zipInput.getAttribute('aria-invalid'), 'true')
        assert.equal(fixture.vatInput.classList.contains('is-invalid'), false)

        // Switching back to Germany makes '10115' valid and clears invalid chrome;
        // filled invalid VAT becomes invalid
        fixture.vatInput.value = 'INVALID'
        fixture.countrySelect.value = 'de'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.zipInput.classList.contains('is-invalid'), false)
        assert.equal(fixture.zipInput.getAttribute('aria-invalid'), null)
        assert.equal(fixture.vatInput.classList.contains('is-invalid'), true)
        assert.equal(fixture.vatInput.getAttribute('aria-invalid'), 'true')

        // Switching to Austria (no VAT pattern check) clears VAT invalid chrome
        fixture.countrySelect.value = 'at'
        fixture.countrySelect.dispatch('change')

        assert.equal(fixture.vatInput.classList.contains('is-invalid'), false)
        assert.equal(fixture.vatInput.getAttribute('aria-invalid'), null)

        component.destroy()
    })

    it('normalizes VAT ID input while pattern is active and stops after destroy', () => {
        const fixture = createFixture({
            prefix: 'billingAddress',
            selectedCountry: 'de',
            withVat: true,
            countries: [
                {
                    id: 'de',
                    vatPattern: '^DE[0-9]{9}$',
                    checkVatPattern: true,
                },
                {
                    id: 'no-check',
                    vatPattern: '^DE[0-9]{9}$',
                    checkVatPattern: false,
                },
            ],
        })

        const component = new AddressInputCountry(fixture.root, {})
        component.init()

        fixture.vatInput.value = 'de 123 456'
        fixture.vatInput.selectionEnd = 6 // right after 'de 123'
        fixture.vatInput.dispatch('input')

        assert.equal(fixture.vatInput.value, 'DE123456')
        assert.equal(fixture.vatInput.selectionStart, 4)
        assert.equal(fixture.vatInput.selectionEnd, 4)

        // Without active pattern, VAT input is not modified
        fixture.countrySelect.value = 'no-check'
        fixture.countrySelect.dispatch('change')

        fixture.vatInput.value = 'de 123'
        fixture.vatInput.dispatch('input')
        assert.equal(fixture.vatInput.value, 'de 123')

        // After destroy, listener is removed even if pattern is active
        fixture.countrySelect.value = 'de'
        fixture.countrySelect.dispatch('change')
        component.destroy()

        fixture.vatInput.value = 'de 999'
        fixture.vatInput.dispatch('input')
        assert.equal(fixture.vatInput.value, 'de 999')
    })
})
