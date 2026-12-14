import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createStorage() {
    const map = new Map()
    return {
        getItem(key) {
            return map.has(key) ? map.get(key) : null
        },
        setItem(key, value) {
            map.set(key, String(value))
        },
        removeItem(key) {
            map.delete(key)
        },
        _map: map,
    }
}

function createField({ name = 'customerComment', form = null, value = '' } = {}) {
    const listeners = new Map()

    return {
        name,
        form,
        value,
        addEventListener(type, fn) {
            const list = listeners.get(type) ?? []
            list.push(fn)
            listeners.set(type, list)
        },
        removeEventListener(type, fn) {
            const list = listeners.get(type)
            if (list) {
                listeners.set(type, list.filter((item) => item !== fn))
            }
        },
        dispatchEvent(event) {
            for (const fn of listeners.get(event.type) ?? []) {
                fn(event)
            }
        },
        _listeners: listeners,
    }
}

function createHost(field) {
    return {
        querySelector(selector) {
            if (field && selector === `[name="${field.name}"]`) {
                return field
            }
            return null
        },
    }
}

describe('Checkout:Confirm:Comment', () => {
    let CheckoutConfirmComment
    let sessionStorage
    let localStorage
    let busListeners
    let elementsById

    function emit(eventName, payload) {
        for (const fn of [...(busListeners.get(eventName) ?? [])]) {
            fn(payload)
        }
    }

    beforeEach(async () => {
        sessionStorage = createStorage()
        localStorage = createStorage()
        busListeners = new Map()
        elementsById = new Map()

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.CSS = { escape: (value) => value }
        globalThis.document = {
            getElementById(id) {
                return elementsById.get(id) ?? null
            },
        }
        globalThis.window = {
            sessionStorage,
            localStorage,
            Shopware: {
                on(eventName, fn) {
                    const list = busListeners.get(eventName) ?? []
                    list.push(fn)
                    busListeners.set(eventName, list)
                },
                off(eventName, fn) {
                    const list = busListeners.get(eventName)
                    if (list) {
                        busListeners.set(eventName, list.filter((item) => item !== fn))
                    }
                },
            },
        }

        const mod = await import('../../../src/Resources/views/components/Checkout/Confirm/Comment.js')
        CheckoutConfirmComment = mod.default
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.CSS
        delete globalThis.document
        delete globalThis.window
    })

    it('restores from sessionStorage and removes legacy localStorage entry on init', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        localStorage.setItem(key, 'stale legacy comment')
        sessionStorage.setItem(key, 'fresh session draft')

        const field = createField()
        const component = new CheckoutConfirmComment(createHost(field), { customerId: 'cust-1' })
        component.init()

        assert.equal(field.value, 'fresh session draft')
        assert.equal(localStorage.getItem(key), null)

        component.destroy()
    })

    it('drops legacy localStorage entry without migrating it when sessionStorage is empty', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        localStorage.setItem(key, 'stale legacy comment')

        const field = createField()
        const component = new CheckoutConfirmComment(createHost(field), { customerId: 'cust-1' })
        component.init()

        assert.equal(field.value, '')
        assert.equal(localStorage.getItem(key), null)
        assert.equal(sessionStorage.getItem(key), null)

        component.destroy()
    })

    it('persists input in sessionStorage only and removes the key when emptied', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        const field = createField()
        const component = new CheckoutConfirmComment(createHost(field), { customerId: 'cust-1' })
        component.init()

        field.value = 'Leave at front door'
        field.dispatchEvent({ type: 'input' })

        assert.equal(sessionStorage.getItem(key), 'Leave at front door')
        assert.equal(localStorage.getItem(key), null)

        field.value = ''
        field.dispatchEvent({ type: 'input' })

        assert.equal(sessionStorage.getItem(key), null)

        component.destroy()
    })

    it('clears sessionStorage on valid confirm form submit and ignores other forms', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        const confirmForm = { id: 'confirmOrderForm' }
        const otherForm = { id: 'vi-address-editor' }
        const field = createField({ form: confirmForm })
        const component = new CheckoutConfirmComment(createHost(field), { customerId: 'cust-1' })
        component.init()

        field.value = 'Ring twice'
        field.dispatchEvent({ type: 'input' })
        assert.equal(sessionStorage.getItem(key), 'Ring twice')

        emit('ViewsTheme:Form:Handler:Submit', { el: otherForm, form: otherForm })
        assert.equal(sessionStorage.getItem(key), 'Ring twice')

        emit('ViewsTheme:Form:Handler:Submit', { el: confirmForm, form: confirmForm })
        assert.equal(sessionStorage.getItem(key), null)
        assert.equal(field.value, 'Ring twice')

        component.destroy()
    })

    it('falls back to document.getElementById(formId) when textarea.form is null', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        const confirmForm = { id: 'customConfirmForm' }
        elementsById.set('customConfirmForm', confirmForm)

        const field = createField({ form: null })
        const component = new CheckoutConfirmComment(createHost(field), {
            customerId: 'cust-1',
            formId: 'customConfirmForm',
        })
        component.init()

        field.value = 'Deliver after 18:00'
        field.dispatchEvent({ type: 'input' })
        assert.equal(sessionStorage.getItem(key), 'Deliver after 18:00')

        emit('ViewsTheme:Form:Handler:Submit', { el: confirmForm, form: confirmForm })
        assert.equal(sessionStorage.getItem(key), null)

        component.destroy()
    })

    it('unregisters input and bus listeners on destroy', () => {
        const key = 'views-theme:checkout:comment:cust-1'
        const confirmForm = { id: 'confirmOrderForm' }
        const field = createField({ form: confirmForm })
        const component = new CheckoutConfirmComment(createHost(field), { customerId: 'cust-1' })
        component.init()

        sessionStorage.setItem(key, 'Keep me')
        component.destroy()

        assert.equal(field._listeners.get('input').length, 0)
        assert.equal(busListeners.get('ViewsTheme:Form:Handler:Submit').length, 0)

        field.value = 'Changed after destroy'
        field.dispatchEvent({ type: 'input' })
        assert.equal(sessionStorage.getItem(key), 'Keep me')

        emit('ViewsTheme:Form:Handler:Submit', { el: confirmForm, form: confirmForm })
        assert.equal(sessionStorage.getItem(key), 'Keep me')
    })

    it('is a safe no-op when customerId is missing', () => {
        const field = createField()
        const component = new CheckoutConfirmComment(createHost(field), { customerId: null })
        component.init()
        component.destroy()

        assert.equal(busListeners.size, 0)
    })
})
