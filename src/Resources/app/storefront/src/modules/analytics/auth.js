/** @module @views-theme/modules/analytics/auth */

const KEY = 'vi.analytics.auth'

/**
 * @param {'login'|'sign_up'} name
 */
export function rememberAuth(name) {
    try {
        window.sessionStorage.setItem(KEY, name)
    } catch {
        // Storage can be disabled or full.
    }
}

/**
 * @returns {void}
 */
export function clearAuth() {
    try {
        window.sessionStorage.removeItem(KEY)
    } catch {
        // Storage may be disabled.
    }
}

/**
 * @param {Function} track
 */
export function reportAuth(track) {
    let name
    try {
        name = window.sessionStorage.getItem(KEY)
    } catch {
        return
    }
    if (name !== 'login' && name !== 'sign_up') {
        return
    }

    clearAuth()
    // Failed submissions render the form again without a redirect.
    const navigation = window.performance?.getEntriesByType?.('navigation')?.[0]
    if (navigation?.redirectCount > 0) {
        track(name, { method: 'mail' })
    }
}
