/**
 * Focus move for dialog shells that open over the page (cookie drawer, cart drawer).
 * Same roles as core offcanvas `saveFocusState` / `setFocus` / `resumeFocusState`.
 *
 * @module @views-theme/modules/shared/drawer-focus
 */

/**
 * @param {string} key
 * @param {Element|null|undefined} trigger
 */
export function saveDialogFocus(key, trigger) {
    window.focusHandler?.saveFocusState?.(key, trigger)
}

/**
 * Core focuses the offcanvas (`tabindex="-1"`). Otherwise the first control inside.
 *
 * @param {Element|null|undefined} root
 */
export function focusDialog(root) {
    if (!root) {
        return
    }

    const handler = window.focusHandler
    const target = root.getAttribute?.('tabindex') != null
        ? root
        : (handler?.getFirstFocusableElement?.(root) || root)

    if (handler?.setFocus) {
        handler.setFocus(target, { preventScroll: true })
        return
    }

    target.focus?.({ preventScroll: true })
}

/**
 * `preventScroll` keeps the page from jumping when focus returns.
 * `fallback` is used when the opener was re-rendered and is no longer connected.
 *
 * @param {string} key
 * @param {Element|null|undefined} trigger
 * @param {Element|null|undefined} [fallback]
 */
export function restoreDialogFocus(key, trigger, fallback = null) {
    const target = trigger?.isConnected ? trigger : fallback
    if (!target?.isConnected) {
        return
    }

    if (trigger?.isConnected && window.focusHandler?.resumeFocusState) {
        window.focusHandler.resumeFocusState(key, { preventScroll: true })
        return
    }

    if (window.focusHandler?.setFocus) {
        window.focusHandler.setFocus(target, { preventScroll: true })
        return
    }

    target.focus?.({ preventScroll: true })
}
