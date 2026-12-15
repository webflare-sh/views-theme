import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

class FakeControl {
    constructor() {
        this.attributes = new Map()
    }

    setAttribute(name, value) {
        this.attributes.set(name, String(value))
    }

    getAttribute(name) {
        return this.attributes.has(name) ? this.attributes.get(name) : null
    }

    removeAttribute(name) {
        this.attributes.delete(name)
    }
}

describe('shared/form setPattern', () => {
    let setPattern

    beforeEach(async () => {
        globalThis.HTMLInputElement = FakeControl
        globalThis.HTMLSelectElement = class FakeSelect {}
        globalThis.HTMLTextAreaElement = class FakeTextArea {}
        globalThis.HTMLButtonElement = class FakeButton {}
        ;({ setPattern } = await import('../../../../src/Resources/app/storefront/src/modules/shared/form.js'))
    })

    afterEach(() => {
        delete globalThis.HTMLInputElement
        delete globalThis.HTMLSelectElement
        delete globalThis.HTMLTextAreaElement
        delete globalThis.HTMLButtonElement
    })

    it('sets pattern for non-empty strings and removes it for null or empty values', () => {
        const input = new FakeControl()

        setPattern(input, '^[0-9]{5}$')
        assert.equal(input.getAttribute('pattern'), '^[0-9]{5}$')

        setPattern(input, null)
        assert.equal(input.getAttribute('pattern'), null)

        setPattern(input, '^DE[0-9]{9}$')
        assert.equal(input.getAttribute('pattern'), '^DE[0-9]{9}$')

        setPattern(input, '')
        assert.equal(input.getAttribute('pattern'), null)
    })

    it('is a safe no-op for missing or non-control elements', () => {
        assert.doesNotThrow(() => setPattern(null, '^[0-9]{5}$'))
        assert.doesNotThrow(() => setPattern(undefined, null))
        assert.doesNotThrow(() => setPattern({}, '^[0-9]{5}$'))
    })
})

describe('shared/form isCaptchaControl', () => {
    let isCaptchaControl

    class FakeInput extends FakeControl {
        constructor(root = null) {
            super()
            this.root = root
        }

        hasAttribute(name) {
            return this.attributes.has(name)
        }

        closest(selector) {
            return this.root && selector.split(',').some((part) => this.root.matches(part.trim())) ? this.root : null
        }
    }

    const root = (attribute) => ({ matches: (selector) => selector === `[${attribute}]` })

    beforeEach(async () => {
        globalThis.HTMLInputElement = FakeInput
        globalThis.HTMLSelectElement = class FakeSelect {}
        globalThis.HTMLTextAreaElement = class FakeTextArea {}
        globalThis.HTMLButtonElement = class FakeButton {}
        ;({ isCaptchaControl } = await import('../../../../src/Resources/app/storefront/src/modules/shared/form.js'))
    })

    afterEach(() => {
        delete globalThis.HTMLInputElement
        delete globalThis.HTMLSelectElement
        delete globalThis.HTMLTextAreaElement
        delete globalThis.HTMLButtonElement
    })

    it('matches hidden inputs validated by the core captcha plugins', () => {
        for (const attribute of ['data-basic-captcha', 'data-google-re-captcha-v2', 'data-google-re-captcha-v3']) {
            const input = new FakeInput(root(attribute))
            input.setAttribute('data-validate-hidden', 'true')
            assert.equal(isCaptchaControl(input), true, attribute)
        }
    })

    it('ignores visible captcha fields and hidden inputs outside a captcha', () => {
        assert.equal(isCaptchaControl(new FakeInput(root('data-basic-captcha'))), false)

        const outside = new FakeInput()
        outside.setAttribute('data-validate-hidden', 'true')
        assert.equal(isCaptchaControl(outside), false)
        assert.equal(isCaptchaControl(null), false)
    })
})
