import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: ScrollArea } = await import('../../../src/Resources/views/components/Scroll/Area.js')

function createArea(overrides = {}) {
    const attrs = new Map()
    const area = new ScrollArea()
    area.el = {
        clientHeight: 100,
        scrollHeight: 100,
        scrollTop: 0,
        clientWidth: 100,
        scrollWidth: 100,
        scrollLeft: 0,
        setAttribute: (name, value) => attrs.set(name, String(value)),
        removeAttribute: (name) => attrs.delete(name),
        getAttribute: (name) => (attrs.has(name) ? attrs.get(name) : null),
        hasAttribute: (name) => attrs.has(name),
        ...overrides,
    }
    return { area, attrs }
}

function assertNoCoreAttrs(attrs) {
    assert.equal(attrs.has('data-scroll-up'), false)
    assert.equal(attrs.has('data-scroll-down'), false)
}

test('Scroll:Area sets vertical direction tokens on data-scroll-area', () => {
    const { area, attrs } = createArea({ scrollHeight: 300 })

    const check = (scrollTop, expected) => {
        area.el.scrollTop = scrollTop
        area.sync()
        assertNoCoreAttrs(attrs)
        assert.equal(area.el.getAttribute('data-scroll-area'), expected)
    }

    check(0, 'down')
    check(100, 'up down')
    check(200, 'up')
})

test('Scroll:Area sets horizontal direction tokens on data-scroll-area', () => {
    const { area, attrs } = createArea({ scrollWidth: 300 })

    const check = (scrollLeft, expected) => {
        area.el.scrollLeft = scrollLeft
        area.sync()
        assertNoCoreAttrs(attrs)
        assert.equal(area.el.getAttribute('data-scroll-area'), expected)
    }

    check(0, 'end')
    check(100, 'start end')
    check(200, 'start')
})

test('Scroll:Area removes data-scroll-area when nothing is scrollable', () => {
    const { area, attrs } = createArea({ scrollHeight: 300 })
    area.el.scrollTop = 100
    area.sync()
    assert.equal(area.el.getAttribute('data-scroll-area'), 'up down')

    area.el.scrollHeight = area.el.clientHeight
    area.el.scrollTop = 0
    area.sync()
    assert.equal(area.el.hasAttribute('data-scroll-area'), false)
    assertNoCoreAttrs(attrs)
})
