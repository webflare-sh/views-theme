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
        this._sync = this._sync.bind(this)

        // The header stays visible while its original position scrolls out of view.
        this._sentinel = document.createElement('div')
        this._sentinel.className = 'vi-header-main__sentinel'
        this._sentinel.setAttribute('aria-hidden', 'true')
        this._header.before(this._sentinel)

        if (typeof IntersectionObserver !== 'undefined') {
            this._observer = new IntersectionObserver(this._sync, {
                threshold: 1,
            })
            this._observer.observe(this._sentinel)
        } else {
            this._scheduleSync = this._scheduleSync.bind(this)
            window.addEventListener('scroll', this._scheduleSync, {
                passive: true,
            })
            window.addEventListener('resize', this._scheduleSync, {
                passive: true,
            })
        }

        window.addEventListener('pageshow', this._sync)
        this._sync()
    }

    destroy() {
        if (!this._header) {
            return
        }

        window.removeEventListener('pageshow', this._sync)
        this._observer?.disconnect()
        this._observer = null
        window.removeEventListener('scroll', this._scheduleSync)
        window.removeEventListener('resize', this._scheduleSync)
        if (this._frame !== null) {
            cancelAnimationFrame(this._frame)
            this._frame = null
        }

        this._sentinel.remove()
        this._sentinel = null
        this._header.removeAttribute('data-stuck')
        this._header = null
    }

    _scheduleSync() {
        if (this._frame !== null) {
            return
        }

        this._frame = requestAnimationFrame(() => {
            this._frame = null
            this._sync()
        })
    }

    _sync() {
        if (!this._sentinel) {
            return
        }

        const stuck = this._sentinel.getBoundingClientRect().top < 0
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
