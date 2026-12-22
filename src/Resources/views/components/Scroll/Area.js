import { scrollEdges } from '@views-theme/modules/shared/scroll.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ScrollArea extends ShopwareComponent {
    init() {
        this._onScroll = this._syncScrollEdges.bind(this)
        this._resizeObserver = null

        this.el.addEventListener('scroll', this._onScroll, { passive: true })

        if (typeof ResizeObserver !== 'undefined') {
            this._resizeObserver = new ResizeObserver(() => {
                this._syncScrollEdges()
            })
            this._resizeObserver.observe(this.el)
        }

        requestAnimationFrame(() => {
            this._syncScrollEdges()
        })
    }

    destroy() {
        this.el.removeEventListener('scroll', this._onScroll)
        this._resizeObserver?.disconnect()
        this._resizeObserver = null
        this.el.removeAttribute('data-can-scroll-up')
        this.el.removeAttribute('data-can-scroll-down')
        this.el.removeAttribute('data-can-scroll-start')
        this.el.removeAttribute('data-can-scroll-end')
    }

    sync() {
        this._syncScrollEdges()
    }

    _syncScrollEdges() {
        const { scrollTop, clientHeight, scrollHeight } = this.el

        const canUp = scrollTop > 1
        const canDown = scrollTop + clientHeight < scrollHeight - 1

        const { atStart, atEnd } = scrollEdges(this.el)
        const canStart = !atStart
        const canEnd = !atEnd

        this.el.dataset.canScrollUp = canUp ? 'true' : 'false'
        this.el.dataset.canScrollDown = canDown ? 'true' : 'false'
        this.el.dataset.canScrollStart = canStart ? 'true' : 'false'
        this.el.dataset.canScrollEnd = canEnd ? 'true' : 'false'
    }
}
