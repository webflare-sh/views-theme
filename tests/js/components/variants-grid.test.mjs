import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../helpers/dom.mjs'

const NativeFormData = globalThis.FormData
const quantitySelector = '[data-component="ViewsTheme:QuantityInput"] input[type="number"]'

function quantityInput(id) {
    return {
        name: `lineItems[${id}][quantity]`,
        min: '0',
        max: '250',
        step: '5',
        value: '0',
        getAttribute(name) {
            return this[name]
        },
        closest(selector) {
            return selector === quantitySelector ? this : null
        },
    }
}

describe('VariantsGrid:Container', () => {
    let dom, grid, input, button, form, memory, listeners, events

    beforeEach(async () => {
        dom = installDom()
        events = []
        Object.assign(window, {
            addEventListener() {},
            removeEventListener() {},
            Shopware: {
                on() {},
                off() {},
                emit: (name, payload) => events.push({ name, ...payload }),
            },
        })
        document.createElement = () => ({
            get innerHTML() {
                return this.textContent
            },
        })

        input = quantityInput('a')
        button = {}
        const body = {
            set innerHTML(id) {
                input = quantityInput(id)
            },
        }
        memory = {
            innerHTML: '',
            insertAdjacentHTML(position, html) {
                this.innerHTML += html
            },
        }
        form = Object.assign(new EventTarget(), {
            classList: { toggle() {} },
            setAttribute() {},
            getAttribute: (name) => (name === 'action' ? '/add' : null),
        })
        globalThis.FormData = class extends NativeFormData {
            constructor(target) {
                super()
                if (target === form) {
                    this.append(input.name, input.value)
                    for (const [, name, value] of memory.innerHTML.matchAll(/<input type="hidden" name="([^"]+)" value="([^"]*)">/g)) {
                        this.append(name, value)
                    }
                }
            }
        }

        listeners = new Map()
        const elements = { form, tbody: body, 'button[type="submit"]': button, '[data-action="memory"]': memory }
        const root = {
            querySelector: (selector) => elements[selector] ?? null,
            querySelectorAll: (selector) => (selector === quantitySelector ? [input] : []),
            getAttribute: (name) => ({ 'data-load-url': '/load', 'data-parent-id': 'parent' })[name],
            contains: (element) => element === input,
            addEventListener: (type, handler) => listeners.set(type, handler),
            removeEventListener: (type) => listeners.delete(type),
        }
        globalThis.ShopwareComponent = class {
            constructor(el) {
                this.el = el
                this.options = this.constructor.options
            }
        }
        const { default: Container } = await import('../../../src/Resources/views/components/VariantsGrid/Container.js')
        grid = new Container(root)
        grid.init()
    })

    afterEach(() => {
        grid.destroy()
        globalThis.FormData = NativeFormData
        delete globalThis.ShopwareComponent
        uninstallDom()
    })

    function enterQuantity(type) {
        input.value = '100'
        listeners.get(type)({ target: input })
    }

    function submit() {
        const event = new Event('submit', { cancelable: true })
        form.dispatchEvent(event)
        assert.equal(event.defaultPrevented, true)
        const payload = events.pop()
        assert.equal(payload.name, 'ViewsTheme:Cart:Add')
        assert.equal(payload.url, '/add')
        return payload.formData
    }

    it('submits visible and off-page quantities in one cart mutation', async () => {
        enterQuantity('input')
        dom.respond({ rows: 'b' })
        await grid._loadPage(2, [], { history: false })
        enterQuantity('change')
        const submitted = submit()
        assert.equal(submitted.get('lineItems[a][id]'), 'a')
        assert.equal(submitted.get('lineItems[a][quantity]'), '100')
        assert.equal(submitted.get('lineItems[b][quantity]'), '100')
        assert.equal(events.length, 0)
    })

    function assertSubmission() {
        const formData = submit()
        assert.deepEqual(formData.getAll('lineItems[a][quantity]'), ['100'])
    }

    for (const type of ['input', 'change']) {
        it(`enables submit for a three-digit quantity on ${type}`, () => {
            assert.equal(button.disabled, true)
            enterQuantity(type)
            assert.equal(button.disabled, false)
        })
    }

    it('submits the off-page quantity and restores it without duplicates when the row returns', async () => {
        enterQuantity('input')
        dom.respond({ rows: 'b' })
        await grid._loadPage(2, [], { history: false })
        assert.equal(input.name, 'lineItems[b][quantity]')
        assert.equal(input.value, '0')
        assertSubmission()

        dom.respond({ rows: 'a' })
        await grid._loadPage(1, [], { history: false })
        assert.equal(input.name, 'lineItems[a][quantity]')
        assert.equal(input.value, '100')
        assertSubmission()
        assert.equal(memory.innerHTML, '')
    })
})
