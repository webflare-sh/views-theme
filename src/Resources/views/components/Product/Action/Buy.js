import { publishAddToCart } from '@views-theme/modules/analytics/add-to-cart.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductActionBuy extends ShopwareComponent {
    static options = {
        addEvent: 'ViewsTheme:Cart:Add',
    }

    init() {
        this._onSubmit = this._onSubmit.bind(this)
        // Capture so the core AddToCart plugin (mounted for GoogleAnalytics)
        // does not also post the form or open OffCanvasCart.
        this.el.addEventListener('submit', this._onSubmit, { capture: true })
    }

    destroy() {
        this.el.removeEventListener('submit', this._onSubmit, { capture: true })
    }

    _onSubmit(event) {
        event.preventDefault()
        event.stopImmediatePropagation()

        const formData = new FormData(this.el)

        publishAddToCart(this.el, formData)

        window.Shopware.emit(this.options.addEvent, {
            formData,
            source: this.el,
        })
    }
}
