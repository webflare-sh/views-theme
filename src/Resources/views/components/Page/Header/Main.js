/**
 * @extends {ShopwareComponent}
 */
export default class HeaderMain extends ShopwareComponent {
    static options = {
        changeEvent: 'ViewsTheme:Page:Header:StickyChange',
    }

    init() {
        this._header = this.el.closest('header')
        if (!this._header) {
            return
        }

        this._stuck = null
        this._frame = null
        this._threshold = 0
        this._onScroll = this._onScroll.bind(this)
        this._onResize = this._onResize.bind(this)

        window.addEventListener('scroll', this._onScroll, { passive: true })
        window.addEventListener('resize', this._onResize, { passive: true })
        window.addEventListener('pageshow', this._onResize)
        this._onResize()
    }

    destroy() {
        if (!this._header) {
            return
        }

        window.removeEventListener('scroll', this._onScroll)
        window.removeEventListener('resize', this._onResize)
        window.removeEventListener('pageshow', this._onResize)
        if (this._frame !== null) {
            cancelAnimationFrame(this._frame)
            this._frame = null
        }

        this._header.removeAttribute('data-stuck')
        this._header = null
    }

    _onScroll() {
        if (this._frame !== null) {
            return
        }

        this._frame = requestAnimationFrame(() => {
            this._frame = null
            this._sync()
        })
    }

    _onResize() {
        this._threshold = this._measure()
        this._sync()
    }

    // The natural top of a sticky header equals the bottom of the content before it,
    // which does not move while the header itself is stuck.
    _measure() {
        const previous = this._header.previousElementSibling
        const rect = previous
            ? previous.getBoundingClientRect().bottom
            : this._header.parentElement?.getBoundingClientRect().top ?? 0
        return Math.max(0, rect + window.scrollY)
    }

    _sync() {
        if (!this._header) {
            return
        }

        const stuck = window.scrollY > this._threshold
        if (stuck === this._stuck) {
            return
        }

        const initial = this._stuck === null
        this._stuck = stuck
        this._header.setAttribute('data-stuck', String(stuck))

        const payload = { el: this._header, stuck }
        if (!initial) {
            window.Shopware.emit(this.options.changeEvent, payload)
        } else if (stuck) {
            window.Shopware.emitQueued(this.options.changeEvent, payload)
        }
    }
}
