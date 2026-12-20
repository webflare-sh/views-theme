import { track } from '@views-theme/modules/analytics/ga4.js'
import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * @extends {ShopwareComponent}
 */
export default class CartActionCheckout extends ShopwareComponent {
    init() {
        this._onClick = this._onClick.bind(this)
        this.el.addEventListener('click', this._onClick)
    }

    destroy() {
        this.el.removeEventListener('click', this._onClick)
    }

    _onClick() {
        const owner = this.el.closest('[data-component="ViewsTheme:Cart:Page"], [data-component="ViewsTheme:Cart:Drawer:Body"]')
        const cart = owner && getInstanceByElement(owner.dataset.component, owner)?.analytics
        if (cart?.items?.length) {
            track('begin_checkout', cart)
        }
    }
}
