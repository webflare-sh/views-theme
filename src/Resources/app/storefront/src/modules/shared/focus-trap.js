/**
 * @module @views-theme/modules/shared/focus-trap
 */

/**
 * @param {KeyboardEvent} event
 * @param {Element} root
 */
export function trapFocus(event, root) {
    if (!(event instanceof KeyboardEvent) || event.key !== 'Tab' || !root) {
        return
    }

    const fh = window.focusHandler
    if (!fh?.getFocusableElements || !fh?.setFocus) {
        return
    }

    const focusables = Array.from(fh.getFocusableElements(root))

    if (!focusables.length) {
        event.preventDefault()
        return
    }

    const first = focusables[0]
    const last = focusables[focusables.length - 1]
    const active = document.activeElement

    // The dialog shell (tabindex="-1") contains itself, so it is not "outside",
    // and it is not in the focusable list. Tab from it must still stay inside.
    if (event.shiftKey) {
        if (active === first || active === root || !root.contains(active)) {
            event.preventDefault()
            fh.setFocus(last, { focusVisible: true })
        }
        return
    }

    if (active === last || active === root || !root.contains(active)) {
        event.preventDefault()
        fh.setFocus(first, { focusVisible: true })
    }
}
