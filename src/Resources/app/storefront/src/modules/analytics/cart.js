/**
 * @module @views-theme/modules/analytics/cart
 */

import { track } from '@views-theme/modules/analytics/ga4.js'

/**
 * @param {Element|null} owner
 * @returns {object|null}
 */
export function cartSnapshot(owner) {
    try {
        return JSON.parse(owner?.getAttribute('data-component-options') || '{}').analytics ?? null
    } catch {
        return null
    }
}

function requestedLines(form) {
    const ids = new Set()
    for (const [key, quantity] of form) {
        const match = key.match(/^lineItems\[([^\]]+)\]\[quantity\]$/)
        if (match && Number(quantity) > 0) {
            ids.add(form.get(`lineItems[${match[1]}][id]`) || match[1])
        }
    }
    return ids
}

function asItem(line, quantity, product) {
    const { referencedId, id } = line
    const payload = line.payload ?? {}
    const item = {
        ...product,
        _id: id,
        _productId: referencedId || id,
        item_id: payload.productNumber || product?.item_id || referencedId || id,
        item_name: line.label || product?.item_name,
        price: Number(line.price?.unitPrice ?? product?.price ?? 0),
        quantity,
    }
    if (payload.manufacturerName) {
        item.item_brand = payload.manufacturerName
    }
    if (Array.isArray(payload.options) && payload.options.length) {
        item.item_variant = payload.options.map(entry => entry?.option).filter(Boolean).join(', ')
    }
    if (Array.isArray(payload.categoryNames)) {
        payload.categoryNames.slice(0, 5).forEach((name, i) => {
            item[`item_category${i ? i + 1 : ''}`] = name
        })
    }
    return item
}

/**
 * @param {import('@views-theme/modules/types.js').CartQueueJob} job
 * @param {object[]} before
 * @param {object[]} after
 * @param {string} currency
 * @returns {void}
 */
export function trackCartDelta({ action, payload }, before, after, currency) {
    // An omitted quantity is unknown, even when the matching line exists in both responses.
    if ([...before, ...after].some(line => !line?.id || !Number.isInteger(line.quantity))) {
        return
    }
    const remove = action === 'remove'
    const number = payload.formData?.get('number')?.trim().toLowerCase()
    const ids = remove ? new Set([payload.lineItemId]) : requestedLines(payload.formData)
    const baseline = new Map((remove ? after : before).map(line => [line.id, line.quantity]))
    const items = []
    for (const line of remove ? before : after) {
        if (!line.good || !line.id) {
            continue
        }
        // A product can also be present under a different, custom line ID.
        if (number ? String(line.payload?.productNumber ?? '').trim().toLowerCase() !== number : !ids.has(line.id)) {
            continue
        }
        const quantity = line.quantity - (baseline.get(line.id) ?? 0)
        if (quantity > 0) {
            items.push(asItem(line, quantity, payload.item))
        }
    }

    if (items.length) {
        const value = items.reduce((total, item) => total + item.price * item.quantity, 0)
        track(remove ? 'remove_from_cart' : 'add_to_cart', { currency, value, items })
    }
}
