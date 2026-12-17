import { describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { publishAddToCart } from '../../../../src/Resources/app/storefront/src/modules/analytics/add-to-cart.js'

describe('publishAddToCart', () => {
    it('dispatches beforeFormSubmit with the form data', () => {
        const form = new EventTarget()
        const formData = new FormData()
        formData.append('lineItems[abc][id]', 'abc')

        let received = null
        form.addEventListener('beforeFormSubmit', (event) => {
            received = event.detail
        })

        publishAddToCart(form, formData)

        assert.equal(received, formData)
    })

    it('ignores a missing form or a payload that is not form data', () => {
        const form = new EventTarget()
        let calls = 0
        form.addEventListener('beforeFormSubmit', () => {
            calls += 1
        })

        publishAddToCart(null, new FormData())
        publishAddToCart(form, null)
        publishAddToCart(form, { lineItems: [] })

        assert.equal(calls, 0)
    })
})
