import { test } from 'node:test'
import assert from 'node:assert/strict'
import { setImmediate } from 'node:timers/promises'

globalThis.ShopwareComponent = class {
    constructor(el, options) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
        this.init()
    }
}
globalThis.HTMLFormElement = class extends EventTarget {}
globalThis.HTMLInputElement = class {}
globalThis.HTMLButtonElement = class {}
globalThis.HTMLTextAreaElement = class {}
globalThis.HTMLSelectElement = class {}
const { default: CmsForm } = await import('../../../src/Resources/views/components/Cms/Form.js')
const { default: Handler } = await import('../../../src/Resources/views/components/Form/Handler.js')

const success = { type: 'success', alert: 'Confirmation' }
const info = { type: 'info', alert: 'Information' }

function mount(action, response, captcha = '') {
    const form = new HTMLFormElement()
    const requests = []
    const alerts = []
    const events = []
    const option = Object.assign(new EventTarget(), { value: 'subscribe' })
    const personal = {}
    const label = {}
    const button = {
        title: 'Subscribe', querySelector: () => label, setAttribute() {}, removeAttribute() {},
    }
    const email = Object.assign(new HTMLInputElement(), {
        valid: true,
        checkValidity() { return this.valid },
        hasAttribute: () => false,
        getAttribute: () => null,
        setAttribute(name, value) { this[name] = value },
        classList: { toggle() {} },
    })
    Object.assign(form, {
        action,
        elements: Object.assign([email], {
            namedItem: (name) => {
                if (name === 'option') return action === '/form/newsletter' ? option : null
                if (name === 'firstName') return { closest: () => personal }
            },
        }),
        contains: () => true,
        querySelectorAll: () => [button],
        querySelector: (selector) => selector.startsWith('button') ? button : selector === '[data-' + captcha + '="true"]',
        reset: () => events.push('reset'),
        reportValidity: () => events.push('invalid'),
    })
    form.addEventListener('onFormResponse', () => events.push('response'))
    const listeners = new Map()
    const messages = { show: (items) => alerts.push(...items), scrollIntoView() {} }
    const root = {
        querySelector: (selector) => selector === 'form' ? form : messages,
        replaceWith(node) {
            assert.equal(node, messages)
            events.push('remove')
        },
        scrollIntoView() {},
    }
    globalThis.window = {
        Shopware: {
            on: (name, fn) => listeners.set(name, fn),
            off: (name) => listeners.delete(name),
            emit: (name, payload) => listeners.get(name)?.(payload),
            getComponentInstanceByElement: (_, el) => el === form ? handler : messages,
        },
        location: { reload: () => events.push('reload') },
    }
    globalThis.FormData = class {
        constructor(source) { assert.equal(source, form) }
    }
    globalThis.fetch = async (url, options) => {
        requests.push({ url, ...options })
        return { json: async () => response }
    }
    const handler = new Handler(form, { preventNative: true })
    const owner = new CmsForm(root, { unsubscribeLabel: 'Unsubscribe', errorMessage: 'Failure' })
    const submit = () => form.dispatchEvent(new Event('submit', { cancelable: true }))
    return { form, owner, submit, email, option, personal, button, label, events, requests, alerts }
}

test('invalid contact stays local, valid honeypot posts once and removes the form after confirmation', async () => {
    const view = mount('/form/contact', [success], 'honeypot')
    view.email.valid = false
    assert.equal(view.submit(), false)
    assert.equal(view.email['aria-invalid'], 'true')
    assert.deepEqual(view.requests, [])
    view.email.valid = true
    assert.equal(view.submit(), false)
    view.submit()
    assert.equal(view.button.disabled, true)
    await setImmediate()
    assert.equal(view.requests.length, 1)
    const [post] = view.requests
    assert.equal(post.url, '/form/contact')
    assert.equal(post.method, 'POST')
    assert.equal(post.headers['X-Requested-With'], 'XMLHttpRequest')
    assert.ok(post.body instanceof FormData)
    assert.deepEqual(view.events, ['invalid', 'response', 'reset', 'remove'])
    assert.deepEqual(view.alerts, [success])
})

test('newsletter switches the personal fieldset and button, keeping the form on success plus info', async () => {
    const view = mount('/form/newsletter', [success, info])
    for (const unsubscribe of [false, true, false]) {
        view.option.value = unsubscribe ? 'unsubscribe' : 'subscribe'
        view.option.dispatchEvent(new Event('change'))
        assert.equal(view.personal.hidden, unsubscribe)
        assert.equal(view.personal.disabled, unsubscribe)
        assert.equal(view.label.textContent, unsubscribe ? 'Unsubscribe' : 'Subscribe')
    }
    view.submit()
    await setImmediate()
    assert.deepEqual(view.events, ['response'])
    assert.deepEqual(view.alerts, [success, info])
    assert.equal(view.button.disabled, false)
})

for (const captcha of ['basic-captcha', 'google-re-captcha-v2', 'google-re-captcha-v3']) {
    test(captcha + ' owns submission and can retry a revocation violation', async () => {
        const danger = { type: 'danger', alert: '<ul><li>Violation</li></ul>' }
        const view = mount('/form/revocation/request', [danger], captcha)
        view.submit()
        assert.deepEqual(view.requests, [])
        await view.form.submit()
        assert.equal(view.requests[0].url, '/form/revocation/request')
        assert.deepEqual(view.events, ['response'])
        assert.deepEqual(view.alerts, [danger])
        assert.equal(view.button.disabled, false)
        await view.form.submit()
        assert.equal(view.requests.length, 2)
        assert.deepEqual(view.events, ['response', 'response'])
        view.owner.destroy()
        assert.equal(Object.hasOwn(view.form, 'submit'), false)
    })
}

test('empty responses reload, malformed responses leave fields available', async () => {
    const empty = mount('/form/newsletter', [])
    await empty.form.submit()
    assert.deepEqual(empty.events, ['response', 'reload'])
    const failure = mount('/form/contact', null)
    await failure.form.submit()
    assert.deepEqual(failure.events, ['response'])
    assert.deepEqual(failure.alerts, [{ type: 'danger', alert: 'Failure' }])
})
