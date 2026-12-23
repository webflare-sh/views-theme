import assert from 'node:assert/strict'
import { EventEmitter } from 'node:events'
import { test } from 'node:test'
import { setImmediate } from 'node:timers/promises'

globalThis.ShopwareComponent = class {
    constructor(el, options) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
        this.init()
    }
}
globalThis.HTMLFormElement = class extends EventTarget {}
globalThis.FormData = class {
    constructor(form) { this.form = form }
}
const { default: NewsletterForm } = await import('../../../src/Resources/views/components/Newsletter/Form.js')
const { default: Handler } = await import('../../../src/Resources/views/components/Form/Handler.js')

const success = { type: 'success', alert: 'Confirmation' }
const info = { type: 'info', alert: 'Information' }

function page() {
    const requests = []
    const instances = new Map()
    globalThis.window = { Shopware: new EventEmitter() }
    window.Shopware.getComponentInstanceByElement = (_, el) => instances.get(el)
    globalThis.fetch = async (url, options) => {
        requests.push({ url, ...options })
        return { json: async () => options.body.form.response }
    }

    function mount(response, captcha = '') {
        const alerts = []
        const events = []
        const messages = {}
        const button = { setAttribute() {}, removeAttribute() {} }
        const form = Object.assign(new HTMLFormElement(), {
            action: '/form/newsletter',
            response,
            elements: [],
            querySelectorAll: () => [button],
            querySelector: (selector) => selector === `[data-${captcha}="true"]`,
            reset: () => events.push('reset'),
        })
        form.addEventListener('onFormResponse', () => events.push('response'))
        instances.set(form, new Handler(form, { preventNative: true }))
        instances.set(messages, { show: (items) => alerts.push(...items) })
        const owner = new NewsletterForm({
            querySelector: (selector) => selector === 'form' ? form : messages,
        })
        const submit = () => form.dispatchEvent(new Event('submit', { cancelable: true }))
        return { form, owner, submit, alerts, events, button }
    }

    return { mount, requests }
}

test('CMS and footer post independently and only a success-only response resets the form', async () => {
    const { mount, requests } = page()
    const cms = mount([success])
    const footer = mount([success, info])

    assert.equal(cms.submit(), false)
    cms.submit()
    assert.equal(cms.button.disabled, true)
    assert.equal(requests.length, 1)
    assert.equal(footer.submit(), false)
    await setImmediate()

    assert.equal(requests.length, 2)
    assert.equal(requests[0].body.form, cms.form)
    assert.equal(requests[1].body.form, footer.form)
    for (const post of requests) {
        assert.equal(post.url, '/form/newsletter')
        assert.equal(post.method, 'POST')
        assert.equal(post.headers['X-Requested-With'], 'XMLHttpRequest')
    }
    assert.deepEqual(cms.events, ['response', 'reset'])
    assert.deepEqual(footer.events, ['response'])
    assert.deepEqual(cms.alerts, [success])
    assert.deepEqual(footer.alerts, [success, info])
    assert.equal(cms.button.disabled, false)
    assert.equal(footer.button.disabled, false)
})

test('validation feedback and retries stay inside the submitting newsletter panel', async () => {
    const { mount, requests } = page()
    const violation = { type: 'danger', alert: 'Invalid input' }
    const cms = mount([violation])
    const other = mount([success])

    cms.submit()
    await setImmediate()
    assert.deepEqual(cms.events, ['response'])
    assert.deepEqual(cms.alerts, [violation])
    assert.equal(cms.button.disabled, false)

    cms.form.response = [success]
    cms.submit()
    await setImmediate()
    assert.deepEqual(cms.events, ['response', 'response', 'reset'])
    assert.deepEqual(cms.alerts, [violation, success])
    assert.deepEqual(other.alerts, [])
    assert.deepEqual(other.events, [])
    assert.equal(requests.length, 2)
    assert.ok(requests.every(({ body }) => body.form === cms.form))
})

for (const captcha of ['basic-captcha', 'google-re-captcha-v2', 'google-re-captcha-v3']) {
    test(captcha + ' hands off to the matching form and releases it on destroy', async () => {
        const { mount, requests } = page()
        const cms = mount([info], captcha)
        const footer = mount([success])
        cms.submit()
        assert.equal(requests.length, 0)
        await cms.form.submit()
        assert.equal(requests.length, 1)
        assert.equal(requests[0].body.form, cms.form)
        assert.deepEqual(cms.events, ['response'])
        assert.deepEqual(cms.alerts, [info])
        assert.deepEqual(footer.events, [])
        assert.deepEqual(footer.alerts, [])

        cms.owner.destroy()
        assert.equal(Object.hasOwn(cms.form, 'submit'), false)
        footer.submit()
        await setImmediate()
        assert.deepEqual(footer.events, ['response', 'reset'])
    })
}
