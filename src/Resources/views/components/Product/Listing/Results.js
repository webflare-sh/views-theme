import { getInstanceByElement } from '@views-theme/modules/shared/component.js'
import { registerView } from '@views-theme/modules/analytics/ga4.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductListingResults extends ShopwareComponent {
    static options = {
        listing: null,
    }

    init() {
        const listing = this.options.listing
        if (!listing?.items?.length) {
            return
        }

        // Category breadcrumbs belong to the persistent listing, including after XHR swaps.
        const parent = this.el.closest('[data-component="ViewsTheme:Product:Listing"]')
        const categories = getInstanceByElement('ViewsTheme:Product:Listing', parent)?.options.categories
        if (listing.item_list_id === 'category' && categories?.item_category) {
            const path = Object.values(categories)
            listing.item_list_id = 'category:' + path.join('/')
            listing.item_list_name = path.at(-1)
            for (const item of listing.items) {
                Object.assign(item, categories, {
                    item_list_id: listing.item_list_id,
                    item_list_name: listing.item_list_name,
                })
            }
        }

        this._disposeView = registerView('view_item_list', listing, { element: this.el })
    }

    destroy() {
        this._disposeView?.()
    }

    /** @param {string} productId */
    getItem(productId) {
        return this.options.listing?.items.find((item) => item._productId === productId)
    }
}
