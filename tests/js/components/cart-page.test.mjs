import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createMain(className) {
    return { className }
}

function createRoot(main) {
    return {
        querySelector(selector) {
            return selector === '[data-cart-page-main]' ? main : null
        },
    }
}

describe('Cart:Page', () => {
    let CartPage

    beforeEach(async () => {
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.window = { Shopware: { on() {}, off() {} } }
        ;({ default: CartPage } = await import('../../../src/Resources/views/components/Cart/Page.js'))
    })

    it('syncs the main wrapper classes from the refreshed markup', () => {
        const main = createMain('vi-cart-page__main g-col-xl-5')
        const page = new CartPage(createRoot(main))

        page._syncClass(createRoot(createMain('vi-cart-page__main g-col-xl-8')), '[data-cart-page-main]')

        assert.equal(main.className, 'vi-cart-page__main g-col-xl-8')
    })

    it('leaves the wrapper alone when the refreshed markup has none', () => {
        const main = createMain('vi-cart-page__main g-col-xl-5')
        const page = new CartPage(createRoot(main))

        page._syncClass(createRoot(null), '[data-cart-page-main]')

        assert.equal(main.className, 'vi-cart-page__main g-col-xl-5')
    })
})
