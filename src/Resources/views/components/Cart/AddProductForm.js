import { consentToken } from '@views-theme/modules/analytics/ga4.js'
import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * @extends {ShopwareComponent}
 */
export default class CartAddProductForm extends ShopwareComponent {
    static options = {
        returnUrl: null,
    }

    init() {
        this._onSubmit = this._onSubmit.bind(this)
        this.el.addEventListener('submit', this._onSubmit)
    }

    destroy() {
        this.el.removeEventListener('submit', this._onSubmit)
    }

    _onSubmit(event) {
        if (this._submitting) {
            event.preventDefault()
            return
        }
        if (event.defaultPrevented || !this.options.returnUrl || !consentToken()) {
            return
        }

        const cart = getInstanceByElement('ViewsTheme:Cart', document.querySelector('[data-component="ViewsTheme:Cart"]'))
        if (!cart) {
            return
        }

        // The core route rejects XHR. Keep its redirect and flashes for the cart page.
        event.preventDefault()
        this._submitting = true
        cart.addByNumber(this.el, new FormData(this.el), (ok) => {
            this._submitting = false
            if (ok) {
                window.location.assign(this.options.returnUrl)
            }
        })
    }
}
