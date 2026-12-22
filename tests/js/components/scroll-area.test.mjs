import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: ScrollArea } = await import('../../../src/Resources/views/components/Scroll/Area.js')

test('Scroll:Area tracks vertical edges without setting data-scroll-up or data-scroll-down', () => {
    const area = new ScrollArea()
    area.el = {
        dataset: {},
        clientHeight: 100,
        scrollHeight: 300,
        clientWidth: 100,
        scrollWidth: 100,
        scrollLeft: 0,
    }

    function checkEdges(scrollTop, up, down) {
        area.el.scrollTop = scrollTop
        area.sync()
        const { dataset } = area.el
        assert.equal('scrollUp' in dataset, false)
        assert.equal('scrollDown' in dataset, false)
        assert.equal(dataset.canScrollUp, up)
        assert.equal(dataset.canScrollDown, down)
    }

    checkEdges(0, 'false', 'true')
    checkEdges(100, 'true', 'true')
    checkEdges(200, 'true', 'false')
    area.el.scrollHeight = area.el.clientHeight
    checkEdges(0, 'false', 'false')
})
