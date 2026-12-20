import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

const NativeFormData = globalThis.FormData

describe('Product:Action:Buy', () => {
    let ProductActionBuy, form, emitted

    beforeEach(async () => {
        globalThis.ShopwareComponent = class {
            constructor(el, options) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.FormData = class extends NativeFormData {
            constructor() {
                super()
                this.set('lineItems[a][id]', 'a')
                this.set('lineItems[a][quantity]', '2')
            }
        }
        ;({ default: ProductActionBuy } = await import('../../../src/Resources/views/components/Product/Action/Buy.js'))
        emitted = []
        form = Object.assign(new EventTarget(), { closest: () => null })
        globalThis.window = { Shopware: { emit: (name, payload) => emitted.push({ name, ...payload }) } }
    })

    afterEach(() => {
        globalThis.FormData = NativeFormData
        delete globalThis.window
    })

    it('passes product data to Cart and allows other listeners to run', () => {
        const item = { item_id: 'SKU' }
        const buy = new ProductActionBuy(form, { item })
        buy.init()
        let calls = 0
        form.addEventListener('submit', () => calls++)
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), false)
        assert.equal(calls, 1)
        assert.equal(emitted.length, 1)
        assert.equal(emitted[0].name, 'ViewsTheme:Cart:Add')
        assert.equal(emitted[0].source, form)
        assert.equal(emitted[0].item, item)
        assert.equal(emitted[0].formData.get('lineItems[a][quantity]'), '2')
        buy.destroy()
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), true)
        assert.equal(emitted.length, 1)
    })

    it('uses the current product box item for listing attribution', () => {
        const item = { item_id: 'SKU', item_list_id: 'category', index: 24 }
        form.closest = () => ({})
        window.Shopware.getComponentInstanceByElement = () => ({ getItem: () => item })
        const buy = new ProductActionBuy(form)
        buy.init()
        form.dispatchEvent(new Event('submit', { cancelable: true }))
        assert.equal(emitted[0].item, item)
    })
})
