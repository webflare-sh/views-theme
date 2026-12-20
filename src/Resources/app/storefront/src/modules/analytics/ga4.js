/** @module @views-theme/modules/analytics/ga4 */

import { UPDATE_EVENT } from '@views-theme/modules/cookie/consent.js'
import { getCookie, removeCookie } from '@views-theme/modules/cookie/storage.js'
import { reportAuth, clearAuth } from '@views-theme/modules/analytics/auth.js'

const ANALYTICS = 'google-analytics-enabled'
const ADS = 'google-ads-enabled'
const pending = new Set()
const eventFields = [
    'currency', 'value', 'coupon', 'shipping', 'tax', 'transaction_id', 'shipping_tier', 'payment_type',
    'item_list_id', 'item_list_name', 'search_term', 'method',
]
const categories = ['item_category', 'item_category2', 'item_category3', 'item_category4', 'item_category5']
const itemFields = [
    'item_id', 'item_name', 'item_brand', 'item_variant', ...categories, 'item_list_id', 'item_list_name',
    'index', 'price', 'quantity', 'discount', 'coupon',
]

let config
let token = null
let ads = false
let lastSearch
let registrationShipping
let loadedId
let detailItem
const memory = new Map()

/** @returns {boolean} */
export function isEnabled() {
    return token !== null
}

/** @returns {object|null} Changes when consent lapses during a request. */
export function consentToken() {
    return token
}

function consentMode(analytics, advertising) {
    const ad = advertising ? 'granted' : 'denied'
    return {
        analytics_storage: analytics ? 'granted' : 'denied',
        ad_storage: ad,
        ad_user_data: ad,
        ad_personalization: ad,
    }
}

/**
 * @param {object} settings
 * @returns {() => void}
 */
export function configure(settings) {
    const trackingId = settings.trackingId?.trim()
    if (settings.active !== true || !/^(?:G|GTM)-[A-Za-z0-9]+$/.test(trackingId)) {
        return () => {}
    }

    const { anonymizeIp, enhancedConversions, trackOrders, trackOffcanvasCart } = settings
    config = { trackingId, anonymizeIp, enhancedConversions, trackOrders, trackOffcanvasCart, gtm: trackingId.startsWith('GTM-') }
    window.dataLayer ??= []
    window.gtag ??= function () {
        window.dataLayer.push(arguments)
    }
    window.gtag('consent', 'default', consentMode(false, false))
    document.addEventListener(UPDATE_EVENT, onCookies)

    for (const { name, parameters, emailHash, onSubmit } of settings.views ?? []) {
        if (onSubmit) {
            registrationShipping = parameters
        } else {
            registerView(name, parameters, { emailHash })
        }
    }

    const grants = {}
    if (getCookie(ANALYTICS) === '1') grants.analytics = true
    if (getCookie(ADS) === '1') grants.ads = true
    updateConsent(grants)

    return () => {
        document.removeEventListener(UPDATE_EVENT, onCookies)
        config = undefined
        registrationShipping = undefined
        lastSearch = undefined
        detailItem = undefined
        token = null
        ads = false
        pending.clear()
        memory.clear()
    }
}

function onCookies({ detail }) {
    if (!detail) return
    const changes = {}
    if (Object.hasOwn(detail, ANALYTICS)) changes.analytics = detail[ANALYTICS] === true || detail[ANALYTICS] === '1'
    if (Object.hasOwn(detail, ADS)) changes.ads = detail[ADS] === true || detail[ADS] === '1'
    updateConsent(changes)
}

/** @param {{ analytics?: boolean, ads?: boolean }} changes */
export function updateConsent(changes) {
    if (!config || !changes) return
    const enabled = Object.hasOwn(changes, 'analytics') ? changes.analytics === true : isEnabled()
    const advertising = Object.hasOwn(changes, 'ads') ? changes.ads === true : ads
    const wasEnabled = isEnabled()
    // A CMP may revoke a previous page's grant before this page has loaded a tag.
    const revoked = Object.hasOwn(changes, 'analytics') && !enabled
    const lostAds = Object.hasOwn(changes, 'ads') && !advertising
    const changed = enabled !== wasEnabled || advertising !== ads
    if (!changed && !revoked && !lostAds) return

    ads = advertising
    token = enabled ? token ?? {} : null
    window['ga-disable-' + config.trackingId] = !enabled
    window.gtag('consent', 'update', consentMode(enabled, ads))

    if (revoked || lostAds) {
        window.gtag('set', 'user_data', null)
        store('gclid', null)
    }
    if (revoked) {
        for (const part of document.cookie.split(';')) {
            const name = part.split('=')[0].trim()
            if (/^(_swag_ga|_gat_gtag)/.test(name)) removeCookie(name)
        }
        for (const key of ['steps', 'lists', 'orders', 'categories']) store(key, null)
        detailItem = undefined
        clearAuth()
        lastSearch = undefined
    }
    if (!enabled || !changed) return

    startTag()
    if (!wasEnabled) {
        reportAuth(track)
        for (const view of pending) sendView(view)
    }
}

function startTag() {
    const { trackingId, gtm, anonymizeIp } = config
    const url = new URL(window.location.href)
    const click = url.searchParams.get('gclid')
    url.hash = ''
    for (const key of [...url.searchParams.keys()]) {
        if (!/^(utm_\w+|p|order)$/i.test(key) || url.searchParams.get(key).includes('@')) url.searchParams.delete(key)
    }
    if (ads) {
        if (click && /^[\w.-]{1,256}$/.test(click)) store('gclid', click)
        const stored = read('gclid')
        if (stored && /^[\w.-]{1,256}$/.test(stored)) url.searchParams.set('gclid', stored)
    }

    const settings = {
        anonymize_ip: anonymizeIp === true,
        cookie_domain: 'none',
        cookie_prefix: '_swag_ga',
        page_location: url.href,
    }
    const first = loadedId !== trackingId
    if (gtm) {
        window.gtag('set', settings)
        if (first) window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
    } else {
        if (first) window.gtag('js', new Date())
        else settings.send_page_view = false
        window.gtag('config', trackingId, settings)
    }

    if (first) {
        loadedId = trackingId
        const script = document.createElement('script')
        script.async = true
        script.src = 'https://www.googletagmanager.com/' + (gtm ? 'gtm.js' : 'gtag/js') + '?id=' + trackingId
        document.head.append(script)
    }
}

/**
 * @param {string} name
 * @param {object} parameters
 * @param {{drawer?: boolean, emailHash?: string, element?: Element}} [options]
 * @returns {(() => void) & {update: (parameters: object) => void}}
 */
export function registerView(name, parameters, options = {}) {
    const view = { name, parameters, options }
    pending.add(view)
    if (isEnabled()) sendView(view)
    const dispose = () => { pending.delete(view) }
    dispose.update = (parameters) => { view.parameters = parameters }
    return dispose
}

function sendView(view) {
    if (!isEnabled()) return
    pending.delete(view)
    if (view.options.element?.isConnected !== false) track(view.name, view.parameters, view.options)
}

// Storage can be blocked even after consent. Keep page-local deduplication in that case.
function storageKey(key) {
    return 'google-analytics-' + (window.salesChannelId || config.trackingId) + '-' + key
}

function read(key) {
    if (memory.has(key)) return memory.get(key)
    try {
        const raw = window[key === 'steps' ? 'sessionStorage' : 'localStorage'].getItem(storageKey(key))
        if (key === 'gclid') return raw
        const entries = JSON.parse(raw)
        return Array.isArray(entries) ? entries : []
    } catch {
        return key === 'gclid' ? null : []
    }
}

function store(key, value) {
    try {
        const storage = window[key === 'steps' ? 'sessionStorage' : 'localStorage']
        if (value === null) storage.removeItem(storageKey(key))
        else storage.setItem(storageKey(key), key === 'gclid' ? value : JSON.stringify(value))
        memory.delete(key)
    } catch {
        memory.set(key, value ?? (key === 'gclid' ? null : []))
    }
}

function duplicate(name, parameters) {
    if (name === 'purchase') {
        const id = String(parameters.transaction_id).trim()
        const orders = read('orders')
        if (!id || orders.includes(id)) return true
        store('orders', [...orders.slice(-99), id])
    }
    if (name === 'purchase' || name === 'begin_checkout') store('steps', null)
    if (name === 'add_shipping_info' || name === 'add_payment_info') {
        const key = name + ':' + (parameters._methodId || parameters.shipping_tier || parameters.payment_type)
        const steps = read('steps')
        if (steps.includes(key)) return true
        store('steps', [...steps, key])
    }
    if (name === 'search') {
        const term = parameters.search_term?.trim()
        if (!term || term === lastSearch) return true
        lastSearch = term
    }
    return false
}

function attribute(name, item, parameters) {
    const now = Date.now()
    const lists = read('lists').filter(entry => entry?.expires > now)
    if (name === 'select_item') {
        const id = item.item_list_id || parameters.item_list_id
        if (!id) return
        const entries = lists.filter(entry => entry.sku !== item.item_id).slice(-19)
        entries.push({
            sku: item.item_id, product: item._productId, expires: now + 30 * 60 * 1000,
            item_list_id: id, item_list_name: item.item_list_name || parameters.item_list_name, index: item.index,
        })
        store('lists', entries)
    } else {
        const match = lists.findLast(entry => entry.sku === item.item_id
            || (entry.product && [item._productId, item._parentId].includes(entry.product)))
        if (!match) return
        store('lists', lists.filter(entry => entry !== match))
        return pick(match, ['item_list_id', 'item_list_name', 'index'])
    }
}

// A cart or order can omit the category path available at the time of the add.
function enrichCategories(name, items) {
    if (name === 'view_item') {
        detailItem = items[0]
        return
    }
    if (name === 'view_item_list' || name === 'select_item') return

    const lang = document.documentElement?.lang
    const now = Date.now()
    const saved = read('categories').filter(entry => entry?.expires > now)
    for (const item of items) {
        if (!item.item_id) continue
        if (!item.item_category) {
            const source = detailItem?.item_id === item.item_id ? detailItem
                : saved.find(entry => entry.sku === item.item_id && entry.lang === lang)
            if (source) Object.assign(item, pick(source, categories))
        }
        if (name === 'add_to_cart' && item.item_category) {
            const previous = saved.findIndex(entry => entry.sku === item.item_id && entry.lang === lang)
            if (previous !== -1) saved.splice(previous, 1)
            saved.push({ sku: item.item_id, lang, expires: now + 30 * 86400000, ...pick(item, categories) })
        }
    }
    if (name === 'add_to_cart') store('categories', saved.slice(-100))
    if (name === 'purchase') store('categories', saved.filter(entry => !items.some(item => item.item_id === entry.sku)))
}

function pick(data, keys) {
    const result = {}
    for (const key of keys) {
        const value = data[key]
        if (Number.isFinite(value)) result[key] = Number(value.toPrecision(12))
        if (typeof value === 'string' && value.trim() && !/@|%40|[a-f0-9]{64}/i.test(value)) {
            result[key] = value.trim()
        }
    }
    return result
}

/**
 * @param {string} name
 * @param {object} [data]
 * @param {{drawer?: boolean, emailHash?: string}} [options]
 */
export function track(name, data, { drawer, emailHash } = {}) {
    if (!isEnabled()) return
    if (name === 'purchase' && config.trackOrders !== true) return
    if (name === 'view_cart' && drawer && config.trackOffcanvasCart !== true) return
    if (name === 'add_shipping_info') data ??= registrationShipping
    if (!data) return

    const parameters = pick(data, eventFields)
    if (parameters.search_term && /(?:\+?\d[ ().-]*){9,}/.test(parameters.search_term)) delete parameters.search_term
    if (name === 'search' || name === 'view_search_results') {
        if (!parameters.search_term) return
    } else if (name !== 'login' && name !== 'sign_up') {
        if (!data.items?.length) return
        parameters.items = data.items.map(item => pick(item, itemFields))
    }
    if (name === 'purchase' && !parameters.transaction_id) return
    if (duplicate(name, data)) return

    if (name === 'select_item' || name === 'view_item') {
        Object.assign(parameters.items[0], attribute(name, data.items[0], parameters))
    }
    if (parameters.items) enrichCategories(name, parameters.items)

    const enhanced = name === 'purchase' && config.enhancedConversions === true && ads && /^[a-f0-9]{64}$/.test(emailHash)
    const detail = { name, parameters: structuredClone(parameters) }
    // A missing SKU can fall back to a Shopware ID for Google only.
    detail.parameters.items?.forEach((item, index) => {
        const { _productId, _id } = data.items[index]
        if (item.item_id === _productId || item.item_id === _id) delete item.item_id
    })

    try {
        if (enhanced) window.gtag('set', 'user_data', { sha256_email_address: emailHash })
        if (!config.gtm) {
            window.gtag('event', name, parameters)
        } else if (parameters.items) {
            window.dataLayer.push({ ecommerce: null })
            window.dataLayer.push({ event: name, ecommerce: parameters })
        } else {
            window.dataLayer.push({ event: name, ...parameters })
        }
    } finally {
        if (enhanced) window.gtag('set', 'user_data', null)
    }

    document.dispatchEvent(new CustomEvent('ViewsTheme:Analytics:Event', { detail }))
}
