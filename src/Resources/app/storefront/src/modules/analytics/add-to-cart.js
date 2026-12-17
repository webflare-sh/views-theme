/**
 * @module @views-theme/modules/analytics/add-to-cart
 */

/**
 * Dispatch the core AddToCart `beforeFormSubmit` event.
 *
 * Shopware's GoogleAnalytics plugin subscribes to that event on each
 * `[data-add-to-cart]` form. Publishing it here is what makes `add_to_cart`
 * fire. The theme still owns the request and the cart drawer.
 *
 * @param {EventTarget|null} form
 * @param {FormData|null} formData
 */
export function publishAddToCart(form, formData) {
    if (!form || typeof form.dispatchEvent !== 'function' || !(formData instanceof FormData)) {
        return
    }

    form.dispatchEvent(new CustomEvent('beforeFormSubmit', { detail: formData }))
}
