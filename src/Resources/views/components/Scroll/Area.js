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
        this.el.removeAttribute('data-scroll-area')
    }

    sync() {
        this._syncScrollEdges()
    }

    _syncScrollEdges() {
        const { scrollTop, clientHeight, scrollHeight } = this.el

        const { atStart, atEnd } = scrollEdges(this.el)

        const directions = [
            scrollTop > 1 && 'up',
            scrollTop + clientHeight < scrollHeight - 1 && 'down',
            !atStart && 'start',
            !atEnd && 'end',
        ].filter(Boolean)

        if (directions.length) {
            this.el.setAttribute('data-scroll-area', directions.join(' '))
        } else {
            this.el.removeAttribute('data-scroll-area')
        }
    }
}
