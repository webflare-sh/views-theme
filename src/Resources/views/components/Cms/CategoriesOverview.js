/**
 * @extends {ShopwareComponent}
 */
export default class CategoriesOverview extends ShopwareComponent {
    init() {
        if (typeof ResizeObserver === 'undefined') return

        this._resizeObserver = new ResizeObserver((entries) => {
            for (const { target, contentRect } of entries) {
                const { width, height } = contentRect
                this._updateImageSize(target, width, height)
            }
        })

        for (const image of this.el.querySelectorAll('img[srcset]')) {
            this._resizeObserver.observe(image)
        }
    }

    destroy() {
        this._resizeObserver?.disconnect()
        this._resizeObserver = null
    }

    _updateImageSize(image, width, height) {
        if (width <= 0 || height <= 0) return

        let sourceWidth = width
        if (getComputedStyle(image).objectFit === 'cover') {
            const originalWidth = Number(image.getAttribute('width'))
            const originalHeight = Number(image.getAttribute('height'))
            if (
                Number.isInteger(originalWidth) &&
                originalWidth > 0 &&
                Number.isInteger(originalHeight) &&
                originalHeight > 0
            ) {
                sourceWidth = Math.max(
                    width,
                    (height * originalWidth) / originalHeight,
                )
            }
        }

        const sizes = `${Math.ceil(sourceWidth)}px`
        if (image.sizes !== sizes) {
            image.sizes = sizes
        }
    }
}
