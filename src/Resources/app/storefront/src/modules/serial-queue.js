/**
 * @module @views-theme/modules/serial-queue
 */

/**
 * @template TJob
 */

/**
 * @template TJob
 * @typedef {object} SerialQueue
 * @property {(job: TJob, run: (job: TJob) => Promise<void>) => Promise<void>} enqueue
 * @property {() => void} clear
 * @property {boolean} busy
 */

/**
 * @template TJob
 * @param {import('@views-theme/modules/types.js').SerialQueueOptions<TJob>} [options]
 * @returns {SerialQueue<TJob>}
 */
export function createSerialQueue(options = {}) {
    let busy = false
    /** @type {Map<string|symbol, TJob>} */
    const pending = new Map()

    /**
     * @param {TJob} job
     * @param {(job: TJob) => Promise<void>} run
     */
    async function enqueue(job, run) {
        // Without a key function only the last job waits. Unkeyed jobs otherwise keep their own FIFO slot.
        const key = options.coalesceKey ? options.coalesceKey(job) || Symbol() : ''
        pending.delete(key)
        pending.set(key, job)

        if (busy) {
            return
        }

        busy = true
        try {
            for (const [id, next] of pending) {
                pending.delete(id)
                await run(next)
            }
        } finally {
            busy = false
        }
    }

    function clear() {
        pending.clear()
    }

    return {
        enqueue,
        clear,
        get busy() {
            return busy
        },
    }
}
