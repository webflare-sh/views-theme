import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: HeaderMain } =
    await import('../../../src/Resources/views/components/Page/Header/Main.js')

function mount(top = 0, withObserver = true) {
    const events = []
    const listeners = new Map()
    const frames = new Map()
    const header = {
        before(node) {
            this.previousElementSibling = node
        },
        setAttribute(name, value) {
            this[name] = value
        },
        removeAttribute(name) {
            delete this[name]
        },
    }
    const sentinel = {
        top,
        setAttribute: header.setAttribute,
        getBoundingClientRect: () => ({ top: sentinel.top }),
        remove: () => delete header.previousElementSibling,
    }
    const record = (method) => (name, payload) => {
        assert.equal(name, 'ViewsTheme:Page:Header:StickyChange')
        assert.equal(payload.el, header)
        assert.equal(typeof payload.stuck, 'boolean')
        assert.deepEqual(payload, { el: header, stuck: payload.stuck })
        assert.equal(header['data-stuck'], String(payload.stuck))
        events.push([method, payload.stuck])
    }
    globalThis.document = { createElement: () => sentinel }
    globalThis.window = {
        Shopware: { emit: record('emit'), emitQueued: record('emitQueued') },
        addEventListener(name, callback, options) {
            if (name === 'scroll') assert.equal(options.passive, true)
            listeners.set(name, callback)
        },
        removeEventListener(name, callback) {
            if (listeners.get(name) === callback) listeners.delete(name)
        },
    }
    let frameId = 0
    globalThis.requestAnimationFrame = (callback) => {
        frames.set(++frameId, callback)
        return frameId
    }
    globalThis.cancelAnimationFrame = (id) => frames.delete(id)
    let observer
    delete globalThis.IntersectionObserver
    if (withObserver) {
        globalThis.IntersectionObserver = class {
            constructor(callback, options) {
                assert.equal(options.threshold, 1)
                this.notify = callback
                observer = this
            }
            observe(node) {
                this.target = node
            }
            disconnect() {
                this.target = null
            }
        }
    }

    const main = new HeaderMain()
    main.el = { closest: (selector) => (selector === 'header' ? header : null) }
    main.options = HeaderMain.options
    main.init()
    return { main, header, sentinel, events, observer, listeners, frames }
}

test('only crossing the natural header position emits a change', () => {
    const { main, header, sentinel, events, observer, listeners } = mount()
    assert.equal(header.previousElementSibling, sentinel)
    assert.equal(sentinel['aria-hidden'], 'true')
    assert.equal(observer.target, sentinel)
    assert.equal(header['data-stuck'], 'false')
    assert.deepEqual([...listeners.keys()], ['pageshow'])

    for (const top of [40, 0, -0.5, -800, 0, 40, -1200]) {
        sentinel.top = top
        observer.notify()
    }
    assert.deepEqual(events, [
        ['emit', true],
        ['emit', false],
        ['emit', true],
    ])

    main.destroy()
    assert.equal(observer.target, null)
    assert.equal(listeners.size, 0)
    assert.equal(header.previousElementSibling, undefined)
    sentinel.top = 0
    observer.notify()
    assert.equal(header['data-stuck'], undefined)
    assert.equal(events.length, 3)
})

test('a restored scroll position queues the initial stuck event and pageshow rechecks it', () => {
    const { main, header, sentinel, events, observer, listeners } = mount(-150)
    assert.equal(header['data-stuck'], 'true')
    assert.deepEqual(events, [['emitQueued', true]])
    observer.notify()
    sentinel.top = 30
    listeners.get('pageshow')()
    listeners.get('pageshow')()
    assert.deepEqual(events, [
        ['emitQueued', true],
        ['emit', false],
    ])
    main.destroy()
})

test('fallback coalesces scroll and resize and cancels pending work on destroy', () => {
    const { main, header, sentinel, events, listeners, frames } = mount(
        40,
        false,
    )
    listeners.get('scroll')()
    listeners.get('scroll')()
    sentinel.top = -10
    listeners.get('resize')()
    assert.equal(frames.size, 1)
    assert.deepEqual(events, [])
    const [frame] = frames.values()
    frames.clear()
    frame()
    assert.deepEqual(events, [['emit', true]])

    sentinel.top = 0
    listeners.get('resize')()
    assert.equal(frames.size, 1)
    main.destroy()
    assert.equal(frames.size, 0)
    assert.equal(listeners.size, 0)
    assert.equal(header.previousElementSibling, undefined)
    assert.equal(header['data-stuck'], undefined)
})
