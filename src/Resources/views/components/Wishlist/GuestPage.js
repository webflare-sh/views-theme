import {
    abortRequest,
    beginRequest,
    fetchText,
} from '@views-theme/modules/shared/http.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'
import { mountComponents } from '@views-theme/modules/shared/component.js'

/**
 * Loads the guest wishlist pagelet from the theme Wishlist owner's local product map.
 *
 * @extends {ShopwareComponent}
 */
export default class WishlistGuestPage extends ShopwareComponent {
    static options = {
        pageletUrl: null,
        changedEvent: 'ViewsTheme:Wishlist:Changed',
        wishlistComponent: 'ViewsTheme:Wishlist',
        limit: 100,
    }

    init() {
        this._fetch = { controller: null, seq: 0 }
        this._destroyed = false
        this._listening = false
        this._errorTemplate = this.el.querySelector(':scope > template')
        this._onChanged = this._onChanged.bind(this)

        const known = window.wishlistProducts
        if (known && typeof known === 'object' && !Array.isArray(known)) {
            void this._load(known)
            return
        }

        this._listening = true
        window.Shopware.on(this.options.changedEvent, this._onChanged)
    }

    destroy() {
        this._destroyed = true
        this._unsubscribe()
        abortRequest(this._fetch)
    }

    _unsubscribe() {
        if (!this._listening) {
            return
        }

        this._listening = false
        window.Shopware.off(this.options.changedEvent, this._onChanged)
    }

    _onChanged(payload) {
        if (payload?.action !== 'load') {
            return
        }

        this._unsubscribe()

        const products =
            payload.products && typeof payload.products === 'object' && !Array.isArray(payload.products)
                ? payload.products
                : window.wishlistProducts && typeof window.wishlistProducts === 'object' && !Array.isArray(window.wishlistProducts)
                  ? window.wishlistProducts
                  : {}

        void this._load(products)
    }

    /**
     * @param {Record<string, unknown>} products
     */
    async _load(products) {
        if (!this.options.pageletUrl) {
            this.el.removeAttribute('aria-busy')
            return
        }

        const productIds = this._selectProductIds(products)
        const request = beginRequest(this._fetch)

        try {
            const html = await fetchText(this.options.pageletUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ productIds }),
                signal: request.signal,
            })

            if (!request.isCurrent() || this._destroyed) {
                return
            }

            const fragment = parseHtmlFragment(html)
            this.el.replaceChildren(...fragment.childNodes)

            await mountComponents(this.el)
            if (!request.isCurrent() || this._destroyed) {
                return
            }

            this._pruneMissing(productIds)
        } catch (error) {
            if (error?.name === 'AbortError' || this._destroyed) {
                return
            }

            console.error('WishlistGuestPage: Failed to load guest wishlist', error)
            this._showError()
        } finally {
            if (!this._destroyed) {
                this.el.removeAttribute('aria-busy')
            }
        }
    }

    /**
     * @param {Record<string, unknown>} products
     * @returns {string[]}
     */
    _selectProductIds(products) {
        const entries = Object.entries(products || {}).map(([id, value]) => {
            const parsed =
                typeof value === 'string' || value instanceof Date
                    ? Date.parse(String(value))
                    : Number.NaN
            return {
                id,
                time: Number.isFinite(parsed) ? parsed : -Infinity,
            }
        })

        entries.sort((a, b) => {
            if (a.time === b.time) {
                return 0
            }
            return b.time - a.time
        })

        const limit = Number(this.options.limit)
        const ids = entries.map((entry) => entry.id)

        return limit > 0 ? ids.slice(0, limit) : ids
    }

    /**
     * @param {string[]} sentIds
     */
    _pruneMissing(sentIds) {
        if (!sentIds.length) {
            return
        }

        const rendered = this._collectRenderedIds()
        const missing = sentIds.filter((id) => !rendered.has(id))
        if (!missing.length) {
            return
        }

        window.Shopware.callMethod(
            this.options.wishlistComponent,
            'pruneGuestIds',
            missing,
        )
    }

    /**
     * @returns {Set<string>}
     */
    _collectRenderedIds() {
        const ids = new Set()

        for (const card of this.el.querySelectorAll('[data-product-information]')) {
            const raw = card.getAttribute('data-product-information')
            if (!raw) {
                continue
            }

            try {
                const info = JSON.parse(raw)
                if (info?.id) {
                    ids.add(String(info.id))
                }
            } catch {
                // ignore malformed product information
            }
        }

        return ids
    }

    _showError() {
        if (!this._errorTemplate?.content) {
            this.el.replaceChildren()
            return
        }

        this.el.replaceChildren(this._errorTemplate.content.cloneNode(true))
    }
}
