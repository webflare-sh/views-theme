import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

globalThis.ShopwareComponent = class {
    constructor(el, options) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}
globalThis.HTMLFormElement = class {
    querySelectorAll() { return [] }
}
const { default: Handler } = await import('../../../src/Resources/views/components/Form/Handler.js')

describe('Account auth analytics', () => {
    beforeEach(() => {
        const storage = new Map()
        globalThis.document = {}
        globalThis.window = {
            Shopware: { emit() {} },
            performance: { getEntriesByType: () => [{ redirectCount: 1 }] },
            sessionStorage: {
                getItem: key => storage.get(key),
                setItem: (key, value) => storage.set(key, value),
                removeItem: key => storage.delete(key),
            },
        }
    })

    function submit(authAction, account = {}, defaultPrevented = false) {
        const form = new HTMLFormElement()
        form.elements = []
        form.elements.namedItem = () => account
        const handler = new Handler(form, { authAction })
        handler._onSubmit({ target: form, defaultPrevented })
    }

    for (const [action, account, expected] of [
        ['login', {}, 'login'],
        ['register', { type: 'hidden' }, 'sign_up'],
        ['register', { checked: true }, 'sign_up'],
        ['convert', {}, 'sign_up'],
    ]) {
        it(`reports ${action} once after a successful redirect`, () => {
            const form = setupAnalytics()
            submit(action, account)
            assert.deepEqual(form.events, [])
            form.destroy()
            const landing = setupAnalytics()
            assert.deepEqual(landing.events, [{ name: expected, parameters: { method: 'mail' } }])
            landing.destroy()
            const reload = setupAnalytics()
            assert.deepEqual(reload.events, [])
            reload.destroy()
        })
    }

    it('reports physical registration shipping but skips guest sign-up', () => {
        const parameters = { shipping_tier: 'Standard', items: [{ item_id: 'SKU' }] }
        const form = setupAnalytics({ views: [{ name: 'add_shipping_info', parameters, onSubmit: true }] })
        assert.deepEqual(form.events, [])
        submit('register', { checked: false })
        submit('register', { checked: false })
        assert.deepEqual(form.events, [{ name: 'add_shipping_info', parameters }])
        form.destroy()
        const landing = setupAnalytics()
        assert.deepEqual(landing.events, [])
        landing.destroy()
    })

    it('does not interrupt valid submission when storage is disabled', () => {
        Object.defineProperty(window, 'sessionStorage', {
            get() { throw new Error('Storage disabled') },
        })
        const form = setupAnalytics()
        submit('login')
        updateConsent({ analytics: false })
        assert.deepEqual(form.events, [])
        form.destroy()
    })

    it('consumes failed submissions and clears pending auth on revocation', () => {
        const form = setupAnalytics()
        submit('login')
        form.destroy()
        window.performance.getEntriesByType = () => [{ redirectCount: 0 }]
        const failure = setupAnalytics()
        assert.deepEqual(failure.events, [])
        window.performance.getEntriesByType = () => [{ redirectCount: 1 }]
        submit('login')
        updateConsent({ analytics: false })
        submit('register', { checked: true })
        updateConsent({ analytics: true })
        submit('login', {}, true)
        assert.deepEqual(failure.events, [])
        failure.destroy()
        const landing = setupAnalytics()
        assert.deepEqual(landing.events, [])
        landing.destroy()
    })
})
