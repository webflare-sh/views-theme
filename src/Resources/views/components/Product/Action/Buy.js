import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductActionBuy extends ShopwareComponent {
    static options = {
        item: null,
        addEvent: 'ViewsTheme:Cart:Add',
    }

    init() {
        this._onSubmit = this._onSubmit.bind(this)
        this.el.addEventListener('submit', this._onSubmit)
    }

    destroy() {
        this.el.removeEventListener('submit', this._onSubmit)
    }

    _onSubmit(event) {
        event.preventDefault()

        const box = getInstanceByElement('ViewsTheme:Product:Box', this.el.closest('[data-component="ViewsTheme:Product:Box"]'))

        window.Shopware.emit(this.options.addEvent, {
            formData: new FormData(this.el),
            item: box?.getItem() ?? this.options.item,
            source: this.el,
        })
    }
}
