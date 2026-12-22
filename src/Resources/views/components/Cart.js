import { consentToken } from '@views-theme/modules/analytics/ga4.js'
import { trackCartDelta } from '@views-theme/modules/analytics/cart.js'
import { fetchJson } from '@views-theme/modules/shared/http.js'
import { createSerialQueue } from '@views-theme/modules/serial-queue.js'
import { request as shippingRequest } from '@views-theme/modules/shipping/store.js'

/**
 * @extends {ShopwareComponent}
 */
export default class Cart extends ShopwareComponent {
    static options = {
        cartJsonUrl: null,
        currency: null,
        changeQuantityPath: null,
        deletePath: null,
        addPath: null,
        promotePath: null,
        configurePath: null,
        addEvent: 'ViewsTheme:Cart:Add',
        removeEvent: 'ViewsTheme:Cart:Remove',
        updateEvent: 'ViewsTheme:Cart:Update',
        promoteEvent: 'ViewsTheme:Cart:Promote',
        changedEvent: 'ViewsTheme:Cart:Changed',
        placeholderId: '00000000000000000000000000000000',
    }

    init() {
        /** @type {import('@views-theme/modules/serial-queue.js').SerialQueue<import('@views-theme/modules/types.js').CartQueueJob>} */
        this._queue = createSerialQueue({
            /**
             * @param {import('@views-theme/modules/types.js').CartQueueJob} job
             */
            coalesceKey: (job) => {
                const id = job?.payload?.lineItemId
                return id ? `${job.action}:${id}` : null
            },
        })
        this._onAdd = this._onAdd.bind(this)
        this._onRemove = this._onRemove.bind(this)
        this._onUpdate = this._onUpdate.bind(this)
        this._onPromote = this._onPromote.bind(this)
        this._onShippingRequest = this._onShippingRequest.bind(this)

        window.Shopware.on(this.options.addEvent, this._onAdd)
        window.Shopware.on(this.options.removeEvent, this._onRemove)
        window.Shopware.on(this.options.updateEvent, this._onUpdate)
        window.Shopware.on(this.options.promoteEvent, this._onPromote)
        this._unsubscribeShipping = shippingRequest.subscribe(this._onShippingRequest)
    }

    destroy() {
        window.Shopware.off(this.options.addEvent, this._onAdd)
        window.Shopware.off(this.options.removeEvent, this._onRemove)
        window.Shopware.off(this.options.updateEvent, this._onUpdate)
        window.Shopware.off(this.options.promoteEvent, this._onPromote)
        this._unsubscribeShipping?.()

        this._queue?.clear()
    }

    _onAdd(payload) {
        const formData = payload?.formData instanceof FormData
            ? payload.formData
            : this._buildAddFormData(payload)

        return this._enqueue('add', async () => {
            await this._post(payload?.url || this.options.addPath, formData)
        }, { ...payload, formData })
    }

    addByNumber(source, formData, onComplete) {
        return this._enqueue('add', async () => {
            await this._post(source.action, formData, false)
        }, { source, formData }, onComplete)
    }

    _onRemove(payload) {
        return this._enqueue('remove', async () => {
            const id = payload?.lineItemId
            if (!id) {
                throw new Error('lineItemId is required')
            }

            const formData = new FormData()
            await this._post(this._urlWithId(this.options.deletePath, id), formData)
        }, payload)
    }

    _onUpdate(payload) {
        void this._enqueue('update', async () => {
            const id = payload?.lineItemId
            const quantity = payload?.quantity
            if (!id || quantity == null) {
                throw new Error('lineItemId and quantity are required')
            }

            const formData = new FormData()
            formData.append('quantity', String(quantity))
            await this._post(this._urlWithId(this.options.changeQuantityPath, id), formData)
        }, payload)
    }

    _onPromote(payload) {
        void this._enqueue('promote', async () => {
            const formData = payload?.formData instanceof FormData
                ? this._forAjax(payload.formData)
                : (() => {
                    const data = new FormData()
                    data.append('code', payload?.code || '')
                    return data
                })()

            await this._post(this.options.promotePath, formData)
        }, payload)
    }

    /**
     * @param {import('@views-theme/modules/shipping/store.js').ShippingRequest|null} request
     */
    _onShippingRequest(request) {
        if (!request) {
            return
        }

        void this._enqueue('configure', async () => {
            const formData = new FormData()
            Object.entries(request.values).forEach(([field, value]) => formData.append(field, value))

            await this._post(this.options.configurePath, formData)
        }, request)
    }

    async _enqueue(action, runner, payload = {}, onComplete) {
        const token = action === 'add' || action === 'remove' ? consentToken() : null
        await this._queue.enqueue({ action, runner, payload, token, onComplete }, async (job) => {
            const before = job.token && job.token === consentToken() ? await this._fetchLines() : null
            try {
                await job.runner()
            } catch (error) {
                console.error(`Cart: ${job.action} failed`, error)
                job.onComplete?.(false)
                this._emitChanged(job, false, error?.message)
                return
            }

            const after = await this._fetchLines()
            if (after) {
                window.cartCount = after.length
                if (before && job.token === consentToken()) {
                    try {
                        trackCartDelta(job, before, after, this.options.currency)
                    } catch {
                        // A broken analytics integration must not block cart updates or navigation.
                    }
                }
            }

            if (job.onComplete) {
                job.onComplete(true)
                return
            }
            this._emitChanged(job, true)
        })
    }

    _emitChanged({ action, payload }, ok, error = null) {
        window.Shopware.emitQueued(this.options.changedEvent, {
            ok,
            action,
            count: window.cartCount || 0,
            ...(action === 'update' ? { quantity: payload.quantity } : {}),
            error,
            source: payload.source || null,
        })
    }

    async _fetchLines() {
        if (!this.options.cartJsonUrl) {
            return null
        }

        try {
            const cart = await fetchJson(this.options.cartJsonUrl)
            return Array.isArray(cart?.lineItems) ? cart.lineItems : null
        } catch {
            // A failed observation must never prevent or repeat the mutation.
            return null
        }
    }

    async _post(url, formData, ajax = true) {
        if (!url) {
            throw new Error('Mutation URL is missing')
        }

        const body = ajax ? this._forAjax(formData) : formData

        const response = await fetch(url, {
            method: 'POST',
            body,
            headers: ajax ? { 'X-Requested-With': 'XMLHttpRequest' } : {},
            redirect: 'manual',
        })

        // Empty redirectTo must be omitted so core returns 200.
        // redirect:manual also blocks following a 302 into a page route (403 XHR).
        if (!response.ok && response.type !== 'opaqueredirect' && response.status !== 0) {
            throw new Error(`Cart mutation failed: ${response.status}`)
        }

        return response
    }

    /**
     * Strip progressive-enhancement redirect fields so createActionResponse
     * returns an empty 200 instead of redirecting to a page (XHR → 403).
     */
    _forAjax(formData) {
        const data = formData instanceof FormData ? formData : new FormData()
        data.delete('redirectTo')
        data.delete('redirectParameters')
        data.delete('forwardTo')
        data.delete('forwardParameters')
        return data
    }

    _urlWithId(template, id) {
        if (!template) {
            return null
        }

        return template.replace(this.options.placeholderId, id)
    }

    _buildAddFormData(payload) {
        const formData = new FormData()
        const items = payload?.items || []

        items.forEach((item, index) => {
            const key = item.key || String(index)
            Object.entries(item).forEach(([field, value]) => {
                if (field === 'key' || value == null) {
                    return
                }
                formData.append(`lineItems[${key}][${field}]`, String(value))
            })
        })

        return formData
    }
}
