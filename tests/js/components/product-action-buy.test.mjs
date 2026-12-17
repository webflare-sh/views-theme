import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

describe('Product:Action:Buy', () => {
    let ProductActionBuy

    beforeEach(async () => {
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        ;({ default: ProductActionBuy } = await import('../../../src/Resources/views/components/Product/Action/Buy.js'))
    })

    it('publishes beforeFormSubmit and then the cart add event', () => {
        const form = documentCreateForm()
        const order = []
        form.addEventListener('beforeFormSubmit', (event) => {
            order.push(['beforeFormSubmit', event.detail.get('lineItems[product-1][id]')])
        })

        const emitted = []
        globalThis.window = {
            Shopware: {
                emit(name, payload) {
                    emitted.push([name, payload.formData.get('brand-name'), payload.source])
                    order.push('emit')
                },
            },
        }

        const buy = new ProductActionBuy(form)
        buy.init()

        let coreHandlerRan = false
        form.addEventListener('submit', () => {
            coreHandlerRan = true
        })

        form.querySelector('[name="lineItems[product-1][id]"]').value = 'product-1'
        form.querySelector('[name="brand-name"]').value = 'Acme'

        const event = new Event('submit', { bubbles: true, cancelable: true })
        form.dispatchEvent(event)

        assert.equal(event.defaultPrevented, true)
        assert.equal(coreHandlerRan, false)
        assert.deepEqual(order, [['beforeFormSubmit', 'product-1'], 'emit'])
        assert.deepEqual(emitted, [['ViewsTheme:Cart:Add', 'Acme', form]])
    })

    it('stops listening after destroy', () => {
        const form = documentCreateForm()
        let published = 0
        form.addEventListener('beforeFormSubmit', () => {
            published += 1
        })
        globalThis.window = { Shopware: { emit() {} } }

        const buy = new ProductActionBuy(form)
        buy.init()
        buy.destroy()

        const event = new Event('submit', { bubbles: true, cancelable: true })
        form.dispatchEvent(event)

        assert.equal(event.defaultPrevented, false)
        assert.equal(published, 0)
    })
})

function documentCreateForm() {
    const form = new EventTarget()
    const fields = new Map([
        ['lineItems[product-1][id]', ''],
        ['brand-name', ''],
    ])

    form.querySelector = (selector) => {
        const name = selector.match(/name="([^"]+)"/)?.[1]
        if (!name || !fields.has(name)) {
            return null
        }

        return {
            get value() {
                return fields.get(name)
            },
            set value(next) {
                fields.set(name, next)
            },
        }
    }

    const NativeFormData = globalThis.FormData
    globalThis.FormData = class FormData extends NativeFormData {
        constructor(target) {
            super()
            if (target === form) {
                for (const [name, value] of fields) {
                    this.append(name, value)
                }
            }
        }
    }

    return form
}
