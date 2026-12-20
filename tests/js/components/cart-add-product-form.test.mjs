import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../helpers/dom.mjs'
import { setupAnalytics } from '../helpers/analytics.mjs'

const NativeFormData = globalThis.FormData

describe('Cart:AddProductForm', () => {
    let form, component, analytics, calls
    beforeEach(async () => {
        installDom()
        form = new EventTarget()
        calls = []
        document.querySelector = () => ({})
        window.Shopware = {
            getComponentInstanceByElement: () => ({
                addByNumber(source, data, done) {
                    calls.push([source, data.get('number')])
                    done(true)
                },
            }),
        }
        window.location.assign = url => calls.push(url)
        globalThis.FormData = class extends NativeFormData {
            constructor() {
                super()
                this.set('number', 'SKU')
            }
        }
        globalThis.ShopwareComponent = class {
            el = form
            options = { returnUrl: '/cart' }
        }
        const { default: AddProductForm } = await import('../../../src/Resources/views/components/Cart/AddProductForm.js')
        component = new AddProductForm()
        component.init()
    })

    afterEach(() => {
        analytics?.destroy()
        component.destroy()
        globalThis.FormData = NativeFormData
        uninstallDom()
    })

    it('preserves native submit without a consented cart owner', () => {
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), true)
        assert.deepEqual(calls, [])
    })

    it('blocks duplicate submits while waiting and permits retry after a failed POST', () => {
        analytics = setupAnalytics()
        window.Shopware.getComponentInstanceByElement = () => ({
            addByNumber(source, data, done) { calls.push(done) },
        })
        const submit = () => form.dispatchEvent(new Event('submit', { cancelable: true }))
        submit()
        submit()
        assert.equal(calls.length, 1)
        calls[0](false)
        submit()
        assert.equal(calls.length, 2)
        assert.deepEqual(analytics.events, [])
    })

    it('delegates once to Cart and navigates after completion without speculative tracking', () => {
        analytics = setupAnalytics()
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), false)
        assert.deepEqual(calls, [[form, 'SKU'], '/cart'])
        assert.deepEqual(analytics.events, [])
        component.destroy()
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), true)
    })
})
