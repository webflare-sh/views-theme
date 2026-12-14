/**
 * Displays the post-login wishlist merge hint when guest items are merged.
 *
 * @extends {ShopwareComponent}
 */
export default class WishlistMergeHint extends ShopwareComponent {
    static options = {
        mergedEvent: 'ViewsTheme:Wishlist:Merged',
    }

    init() {
        this._onMerged = this._onMerged.bind(this)
        window.Shopware.on(this.options.mergedEvent, this._onMerged)
    }

    destroy() {
        window.Shopware.off(this.options.mergedEvent, this._onMerged)
    }

    close() {
        this.el.hidden = true
    }

    _onMerged() {
        this.el.hidden = false
    }
}
