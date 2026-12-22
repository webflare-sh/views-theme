import { registerView } from '@views-theme/modules/analytics/ga4.js'
import { cartSnapshot } from '@views-theme/modules/analytics/cart.js'
import {
    abortRequest,
    beginRequest,
    fetchText,
} from '@views-theme/modules/shared/http.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'

/**
 * @extends {ShopwareComponent}
 */
export default class CartDrawerBody extends ShopwareComponent {
    static options = {
        drawerUrl: null,
        changedEvent: 'ViewsTheme:Cart:Changed',
        flashesComponent: 'ViewsTheme:Cart:Flashes',
        headingComponent: 'ViewsTheme:Cart:Drawer:Heading',
        itemsComponent: 'ViewsTheme:Cart:Items',
        shippingComponent: 'ViewsTheme:Cart:Shipping',
        footerComponent: 'ViewsTheme:Cart:Drawer:Footer',
        analytics: null,
        drawerSelector: '#vi-cart-drawer',
        bodyComponent: 'ViewsTheme:Cart:Drawer:Body',
        pending: false,
    }

    init() {
        this._busy = false
        this._queued = false
        this._fetch = { controller: null, seq: 0 }
        this._pending = this.options.pending === true
        this._onCartChanged = this._onCartChanged.bind(this)
        this._drawerEl = this.el.closest(this.options.drawerSelector) || document.querySelector(this.options.drawerSelector)
        this._alertEl = this.el.querySelector(':scope > [role="alert"]')

        window.Shopware.on(this.options.changedEvent, this._onCartChanged)

        if (this._pending) {
            void this._refresh()
        } else {
            this._view(this.options.analytics)
        }
    }

    destroy() {
        this._disposeView?.()
        window.Shopware.off(this.options.changedEvent, this._onCartChanged)
        abortRequest(this._fetch)
        this._queued = false
    }

    async _onCartChanged(payload) {
        if (!payload || payload.ok === false) {
            this._showError(payload?.error)
            return
        }

        this._clearError()
        await this._refresh()
    }

    async _refresh() {
        if (this._busy) {
            this._queued = true
            return
        }

        if (!this.options.drawerUrl) {
            return
        }

        this._busy = true
        this.el.setAttribute('aria-busy', 'true')

        do {
            this._queued = false
            try {
                const request = beginRequest(this._fetch)
                const html = await fetchText(this.options.drawerUrl, { signal: request.signal })
                if (!request.isCurrent()) {
                    continue
                }
                this._apply(html)
            } catch (error) {
                if (error?.name === 'AbortError' || this._queued) {
                    continue
                }
                console.error('CartDrawerBody: Failed to refresh cart drawer', error)
                if (this._pending && this._alertEl) {
                    // Drop the loader; the next Cart:Changed retries the first fill
                    this.el.replaceChildren(this._alertEl)
                }
                this._showError(null)
            } finally {
                if (!this._queued) {
                    this._busy = false
                    this.el.removeAttribute('aria-busy')
                }
            }
        } while (this._queued)
    }

    /**
     * @param {string} html
     */
    _apply(html) {
        const source = parseHtmlFragment(html)
        const next = source.querySelector(`[data-component="${this.options.bodyComponent}"]`)
        if (!next) {
            throw new Error('CartDrawerBody: response has no drawer body')
        }
        if (this._pending) {
            this._fill(next)
        } else {
            this._swap(source, this.el, this.options.flashesComponent)
            this._swap(source, this.el, this.options.itemsComponent)
            this._swap(source, this.el, this.options.shippingComponent, this.options.footerComponent)
            this._swap(source, this.el, this.options.footerComponent)
        }
        this._swap(source, this._drawerEl || document, this.options.headingComponent)
        this._view(cartSnapshot(next))
    }

    _view(cart) {
        this._disposeView?.()
        this.analytics = cart
        if (cart?.items?.length) {
            this._disposeView = registerView('view_cart', cart, { drawer: true, element: this.el })
        }
    }

    _fill(next) {
        this.el.replaceChildren(...next.childNodes)
        this._alertEl = this.el.querySelector(':scope > [role="alert"]')
        this._pending = false
    }

    /**
     * @param {ParentNode} sourceRoot
     * @param {ParentNode} targetRoot
     * @param {string} componentName
     * @param {string} [beforeComponentName] insert a newly present island before this one
     */
    _swap(sourceRoot, targetRoot, componentName, beforeComponentName) {
        if (!targetRoot) {
            return
        }

        const next = sourceRoot.querySelector(`[data-component="${componentName}"]`)
        const existing = targetRoot.querySelector(`[data-component="${componentName}"]`)

        if (existing && next) {
            existing.replaceWith(next)
            return
        }

        if (existing && !next) {
            existing.remove()
            return
        }

        if (!existing && next) {
            const anchor = beforeComponentName
                ? targetRoot.querySelector(`[data-component="${beforeComponentName}"]`)
                : null
            targetRoot.insertBefore(next, anchor)
        }
    }

    _showError(message) {
        if (!this._alertEl) {
            return
        }

        this._alertEl.hidden = false
        this._alertEl.textContent = message || this._alertEl.dataset.fallback || ''
    }

    _clearError() {
        if (!this._alertEl) {
            return
        }

        this._alertEl.hidden = true
        this._alertEl.textContent = ''
    }
}
