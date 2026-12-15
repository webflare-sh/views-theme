import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

const OWNERS = [
    { tab: 'ViewsTheme:Tabs:Tab', owner: 'ViewsTheme:Tabs', method: 'select' },
    { tab: 'ViewsTheme:Accordion:Header', owner: 'ViewsTheme:Accordion', method: 'open' },
]

/**
 * Opens the reviews tab (or accordion item) of the product and scrolls to it.
 * Without a reviews tab on the page the native anchor navigation stays.
 *
 * @extends {ShopwareComponent}
 */
export default class ProductRatingLink extends ShopwareComponent {
    static options = {
        target: null,
    }

    init() {
        this._onClick = this._onClick.bind(this)
        this.el.addEventListener('click', this._onClick)
    }

    destroy() {
        this.el.removeEventListener('click', this._onClick)
    }

    /**
     * @param {MouseEvent} event
     */
    _onClick(event) {
        const target = this.options.target ? document.getElementById(this.options.target) : null
        if (!target) {
            return
        }

        const match = OWNERS.find(({ tab }) => target.getAttribute('data-component') === tab)
        const ownerEl = match ? target.closest(`[data-component="${match.owner}"]`) : null
        const owner = match ? getInstanceByElement(match.owner, ownerEl) : null
        if (!owner) {
            return
        }

        event.preventDefault()
        owner[match.method](target.id)
        target.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
}
