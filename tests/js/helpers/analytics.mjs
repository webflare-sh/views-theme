import { configure, updateConsent } from '@views-theme/modules/analytics/ga4.js'

export function setupAnalytics(options = {}) {
    const events = []
    const browser = new EventTarget()
    window.location ??= new URL('https://shop.test/')
    window.location.href ??= 'https://shop.test/'
    globalThis.document ??= {}
    document.cookie ??= ''
    document.createElement ??= () => ({})
    document.head ??= { append() {} }
    document.addEventListener = browser.addEventListener.bind(browser)
    document.removeEventListener = browser.removeEventListener.bind(browser)
    document.dispatchEvent = browser.dispatchEvent.bind(browser)
    browser.addEventListener('ViewsTheme:Analytics:Event', ({ detail }) => events.push(detail))
    const destroy = configure({
        active: true,
        trackingId: 'G-TEST',
        trackOrders: true,
        trackOffcanvasCart: true,
        ...options,
    })
    updateConsent({ analytics: true })
    return { events, destroy }
}
