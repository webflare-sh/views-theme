import { getInstanceByElement } from '@views-theme/modules/shared/component.js'
import { track } from '@views-theme/modules/analytics/ga4.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductBox extends ShopwareComponent {
    static options = {
        productId: null,
        item: null,
    }

    init() {
        this._onClick = this._onClick.bind(this)
        this.el.addEventListener('click', this._onClick)
        this.el.addEventListener('auxclick', this._onClick)
    }

    destroy() {
        this.el.removeEventListener('click', this._onClick)
        this.el.removeEventListener('auxclick', this._onClick)
    }

    getItem() {
        if (this.options.item) {
            return this.options.item
        }
        const results = this.el.closest('[data-component="ViewsTheme:Product:Listing:Results"]')
        return getInstanceByElement('ViewsTheme:Product:Listing:Results', results)?.getItem(this.options.productId)
    }

    _onClick(event) {
        if (event.defaultPrevented || (event.type === 'auxclick' && event.button !== 1)) {
            return
        }
        const link = event.target.closest('a[href]')
        if (!link || !this.el.contains(link) || event.target.closest('form, button')) {
            return
        }

        const item = this.getItem()
        if (item?.item_id) {
            track('select_item', {
                item_list_id: item.item_list_id,
                item_list_name: item.item_list_name,
                items: [item],
            })
        }
    }
}
