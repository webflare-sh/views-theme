import {
    abortRequest,
    beginRequest,
    fetchText,
} from '@views-theme/modules/shared/http.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'

/**
 * @extends {ShopwareComponent}
 */
export default class CartPage extends ShopwareComponent {
    static options = {
        pageUrl: null,
        changedEvent: 'ViewsTheme:Cart:Changed',
        flashesComponent: 'ViewsTheme:Cart:Flashes',
        headingComponent: 'ViewsTheme:Cart:Heading',
        itemsComponent: 'ViewsTheme:LineItems:Table',
        analyticsComponent: 'ViewsTheme:Analytics:LineItems',
        asideComponent: 'ViewsTheme:Cart:Page:Aside',
        checkoutComponent: 'ViewsTheme:Cart:Action:Checkout',
    }

    init() {
        this._busy = false
        this._queued = false
        this._fetch = { controller: null, seq: 0 }
        this._onCartChanged = this._onCartChanged.bind(this)

        window.Shopware.on(this.options.changedEvent, this._onCartChanged)
    }

    destroy() {
        window.Shopware.off(this.options.changedEvent, this._onCartChanged)
        abortRequest(this._fetch)
        this._queued = false
    }

    async _onCartChanged(payload) {
        if (!payload || payload.ok === false) {
            this._showError()
            return
        }

        await this._refresh()
    }

    async _refresh() {
        if (this._busy) {
            this._queued = true
            return
        }

        if (!this.options.pageUrl) {
            return
        }

        this._busy = true
        this.el.setAttribute('aria-busy', 'true')

        try {
            do {
                this._queued = false
                const request = beginRequest(this._fetch)
                const html = await fetchText(this.options.pageUrl, { signal: request.signal })
                if (!request.isCurrent()) {
                    continue
                }
                this._apply(html)
            } while (this._queued)
        } catch (error) {
            if (error?.name === 'AbortError') {
                return
            }
            console.error('CartPage: Failed to refresh cart page', error)
            this._showError()
        } finally {
            this._busy = false
            this.el.removeAttribute('aria-busy')
        }
    }

    /**
     * @param {string} html
     */
    _apply(html) {
        const source = parseHtmlFragment(html)
        this._swap(source, this.el, this.options.flashesComponent)
        this._swap(source, this.el, this.options.headingComponent)
        this._swap(source, this.el, this.options.itemsComponent)
        this._swap(source, this.el, this.options.analyticsComponent)
        this._retainCheckoutButton(source)
        this._swap(source, this.el, this.options.asideComponent)
        this._syncClass(source, '[data-cart-page-main]')
    }

    /**
     * Core BeginCheckoutOnCartEvent binds a click listener to this link once, on page load.
     * The link does not change with the cart, so the live node moves into the refreshed aside.
     *
     * @param {ParentNode} sourceRoot
     */
    _retainCheckoutButton(sourceRoot) {
        const nextAside = sourceRoot.querySelector(`[data-component="${this.options.asideComponent}"]`)
        const currentAside = this.el.querySelector(`[data-component="${this.options.asideComponent}"]`)
        if (!nextAside || !currentAside) {
            return
        }

        const live = currentAside.querySelector(`[data-component="${this.options.checkoutComponent}"]`)
        const fresh = nextAside.querySelector(`[data-component="${this.options.checkoutComponent}"]`)
        if (!live || !fresh) {
            return
        }

        fresh.replaceWith(live)
    }

    /**
     * Keeps server-rendered CVA classes (e.g. the empty variant) on a static wrapper in sync.
     *
     * @param {ParentNode} sourceRoot
     * @param {string} selector
     */
    _syncClass(sourceRoot, selector) {
        const next = sourceRoot.querySelector(selector)
        const existing = this.el.querySelector(selector)

        if (next && existing) {
            existing.className = next.className
        }
    }

    /**
     * @param {ParentNode} sourceRoot
     * @param {ParentNode} targetRoot
     * @param {string} componentName
     */
    _swap(sourceRoot, targetRoot, componentName) {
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
            targetRoot.appendChild(next)
        }
    }

    _showError() {
        const flashes = this.el.querySelector(`[data-component="${this.options.flashesComponent}"]`)
        const template = flashes?.querySelector(':scope > template')
        if (!template) {
            return
        }

        flashes.replaceChildren(template, template.content.cloneNode(true))
        flashes.hidden = false
    }
}
