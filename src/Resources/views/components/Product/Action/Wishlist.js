import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductActionWishlist extends ShopwareComponent {
    static options = {
        productId: null,
        item: null,
        currency: null,
        showText: false,
        removeCard: false,
        texts: {
            add: 'Add to wishlist',
            remove: 'Remove from wishlist',
        },
        icons: {
            add: 'heart',
            remove: 'heart-fill',
        },
        toggleEvent: 'ViewsTheme:Wishlist:Toggle',
        changedEvent: 'ViewsTheme:Wishlist:Changed',
    }

    init() {
        this._pressed = false
        this._busy = false
        this._onClick = this._onClick.bind(this)
        this._onChanged = this._onChanged.bind(this)

        this.el.addEventListener('click', this._onClick)
        window.Shopware.on(this.options.changedEvent, this._onChanged)

        const known = window.wishlistProducts
        if (known && typeof known === 'object') {
            this._sync(!!known[this.options.productId])
        } else {
            this._sync(false)
        }
    }

    destroy() {
        this.el.removeEventListener('click', this._onClick)
        window.Shopware.off(this.options.changedEvent, this._onChanged)
    }

    _onClick(event) {
        event.preventDefault()
        event.stopPropagation()

        if (this._busy || !this.options.productId) {
            return
        }

        this._setBusy(true)
        const box = getInstanceByElement('ViewsTheme:Product:Box', this.el.closest('[data-component="ViewsTheme:Product:Box"]'))
        window.Shopware.emit(this.options.toggleEvent, {
            productId: this.options.productId,
            item: box?.getItem() ?? this.options.item,
            currency: this.options.currency,
            source: this.el,
        })
    }

    _onChanged(payload) {
        if (!payload) {
            return
        }

        const productId = this.options.productId
        const isSource = payload.source === this.el
        const targetsThis = !payload.productId || payload.productId === productId

        if (isSource || payload.action === 'load') {
            this._setBusy(false)
        }

        if (!payload.ok && isSource) {
            return
        }

        if (!targetsThis && payload.action !== 'load') {
            return
        }

        const inList = this._inList(payload, productId)
        if (inList !== null) {
            this._sync(inList)
        }

        if (
            this.options.removeCard &&
            payload.ok === true &&
            payload.action === 'remove' &&
            productId &&
            payload.productId === productId
        ) {
            this._removeCard()
        }
    }

    _removeCard() {
        const results = this.el.closest('[data-component="ViewsTheme:Product:Listing:Results"]')
        const card =
            this.el.closest('[role="listitem"]') ?? this.el.closest('[data-product-information]')
        if (!card) {
            return
        }

        card.remove()

        if (
            results &&
            !results.querySelector('[role="listitem"]') &&
            !results.querySelector('[data-product-information]')
        ) {
            this._reloadAfterEmpty()
        }
    }

    _reloadAfterEmpty() {
        const url = new URL(window.location.href)
        if (url.searchParams.has('p')) {
            url.searchParams.delete('p')
            window.location.href = url.toString()
            return
        }

        window.location.reload()
    }

    _inList(payload, productId) {
        if (payload.products && typeof payload.products === 'object') {
            return !!payload.products[productId]
        }

        if (payload.productId === productId && payload.action === 'add') {
            return true
        }

        if (payload.productId === productId && payload.action === 'remove') {
            return false
        }

        return null
    }

    _sync(pressed) {
        this._pressed = !!pressed
        const text = this._pressed ? this.options.texts.remove : this.options.texts.add
        const iconName = this._pressed ? this.options.icons.remove : this.options.icons.add

        this.el.setAttribute('aria-pressed', this._pressed ? 'true' : 'false')
        this.el.setAttribute('aria-label', text)
        this.el.setAttribute('title', text)
        this._applyIcon(iconName)

        if (!this.options.showText) {
            return
        }

        for (const child of this.el.children) {
            if (child.tagName !== 'SPAN') {
                continue
            }

            if (child.getAttribute('aria-hidden') === 'true' || child.querySelector('svg')) {
                continue
            }

            child.textContent = text
            break
        }
    }

    _applyIcon(name) {
        const el = this._iconEl()
        if (!el || !name) {
            return
        }

        const names = [this.options.icons.add, this.options.icons.remove].filter(Boolean)
        for (const n of names) {
            el.classList.remove(`icon-${n}`)
        }

        el.classList.add(`icon-${name}`)
    }

    _iconEl() {
        for (const child of this.el.children) {
            // vi_icon renders a decorative span in CSS mode and an SVG in inline mode.
            if (child.getAttribute('aria-hidden') === 'true' || child.localName === 'svg' || child.querySelector('svg')) {
                return child
            }
        }

        return null
    }

    _setBusy(busy) {
        this._busy = !!busy
        if (this._busy) {
            this.el.setAttribute('aria-busy', 'true')
        } else {
            this.el.removeAttribute('aria-busy')
        }
    }
}
