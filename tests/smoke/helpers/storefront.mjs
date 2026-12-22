import assert from 'node:assert/strict'
import { existsSync } from 'node:fs'
import { delimiter, join } from 'node:path'
import { after, before, describe, it } from 'node:test'

const env = process.env
assert.ok(env.STOREFRONT_URL, 'Set STOREFRONT_URL to the storefront home URL before running npm run test:smoke')
const home = new URL(env.STOREFRONT_URL)
assert.ok(['http:', 'https:'].includes(home.protocol) && !home.username && !home.password,
    'STOREFRONT_URL must be an HTTP(S) URL without credentials')

export const component = name => `[data-component="ViewsTheme:${name}"]`

function systemChromium() {
    const names = ['chromium', 'chromium-browser', 'google-chrome', 'google-chrome-stable', 'chrome', 'chrome.exe']
    return (env.PATH || '').split(delimiter)
        .flatMap(dir => names.map(name => join(dir, name)))
        .find(existsSync)
}

async function launch() {
    let executablePath = env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || undefined
    const { chromium } = await import('playwright').catch(async error => {
        if (error.code !== 'ERR_MODULE_NOT_FOUND') throw error
        const core = await import('playwright-core')
        if (!executablePath && !existsSync(core.chromium.executablePath())) {
            executablePath = systemChromium()
        }
        return core
    })
    return chromium.launch({
        executablePath,
        headless: !/^(false|0)$/i.test(env.SMOKE_HEADLESS),
    })
}

function credentials(raw) {
    if (!raw) return undefined
    const split = raw.indexOf(':')
    assert.ok(split > 0, 'Invalid STOREFRONT_BASIC_AUTH format')
    return { origin: home.origin, username: raw.slice(0, split), password: raw.slice(split + 1) }
}

function cookies(raw) {
    return (raw || '').split(';').map(pair => pair.trim()).filter(Boolean).map(pair => {
        const split = pair.indexOf('=')
        assert.ok(split > 0, 'Invalid STOREFRONT_COOKIE format')
        return { url: home.origin, name: pair.slice(0, split), value: pair.slice(split + 1) }
    }).filter(({ name }) => !['cookie-preference', 'cookie-config-hash'].includes(name))
}

function extraHeaders() {
    let headers
    try {
        headers = JSON.parse(env.STOREFRONT_EXTRA_HEADERS || '{}')
    } catch {
        throw new Error('Invalid STOREFRONT_EXTRA_HEADERS JSON')
    }
    const valid = headers && typeof headers === 'object' && !Array.isArray(headers)
        && Object.values(headers).every(value => typeof value === 'string')
    assert.ok(valid, 'STOREFRONT_EXTRA_HEADERS must be a JSON object of strings')
    return headers
}

export function smoke(name, run) {
    describe(name, () => {
        let browser
        before(async () => { browser = await launch() })
        after(async () => browser?.close())

        for (const viewport of [{ width: 375, height: 812 }, { width: 1280, height: 800 }]) {
            it(`${viewport.width}×${viewport.height}`, async t => {
                const context = await browser.newContext({
                    viewport,
                    httpCredentials: credentials(env.STOREFRONT_BASIC_AUTH),
                })
                const errors = []
                t.after(async () => {
                    await context.close()
                    assert.deepEqual(errors, [], 'Uncaught storefront errors')
                })
                context.setDefaultTimeout(10_000)
                context.setDefaultNavigationTimeout(30_000)
                await context.addCookies(cookies(env.STOREFRONT_COOKIE))
                const headers = extraHeaders()
                if (Object.keys(headers).length) {
                    await context.route(url => url.origin === home.origin, route =>
                        route.continue({ headers: { ...route.request().headers(), ...headers } }))
                }

                const page = await context.newPage()
                page.on('pageerror', error => errors.push(error.message))
                await run(page, viewport)
            })
        }
    })
}

export async function visit(page, path = home) {
    const url = new URL(path, home)
    assert.ok(url.origin === home.origin && !url.username && !url.password,
        'Storefront paths must use the storefront origin without credentials')
    const response = await page.goto(url.href)
    assert.ok(response?.ok(), `Storefront returned HTTP ${response?.status()}`)
}

export async function openDialog(page, trigger, id) {
    await trigger.focus()
    await page.keyboard.press('Enter')
    const dialog = page.locator(`#${id}`)
    await page.locator(`#${id}[data-open="true"]:focus-within`).waitFor()
    return dialog
}

export async function escapeDialog(page, dialog, trigger) {
    await page.keyboard.press('Escape')
    await dialog.waitFor({ state: 'detached' })
    assert.ok(await trigger.evaluate(el => el === document.activeElement), 'Focus should return to the opener')
}
