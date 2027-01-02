import AxeBuilder from '@axe-core/playwright';
import { expect, test as base } from '@playwright/test';
import { randomInt } from 'node:crypto';

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

/** What an association sees without having set anything, as GET /config answers it. */
export const CONFIG = {
    associationName: 'Neighbourhood Watch Example',
    associationShortName: 'Example',
    primaryColor: '#1d4ed8',
    accentColor: '#1e3a8a',
    primaryDarkColor: '#93b4fc',
    accentDarkColor: '#dbe5ff',
    logoUrl: null,
    icons: [],
    language: 'nl',
    welcomeText: [{ language: 'nl', text: 'Welkom.' }],
    emergencyText: [{ language: 'nl', text: 'Bel 112.' }],
    privacyUrl: null,
    accessibilityUrl: null,
    minimumWalkers: 2,
    maximumWalkers: 7,
    contact: { name: null, email: null, phone: null },
    contactLinks: null,
    version: null,
};

/**
 * Every test fails on an error in the console, an uncaught error and anything the Content-Security-Policy refuses. A
 * test that wants one of the console errors names it in `allowedErrors`.
 */
export const test = base.extend({
    allowedErrors: [[], { option: true }],

    // The app counts failed logins and codes per address, so each test comes from an address of its own.
    extraHTTPHeaders: async ({}, use) => {
        await use({ 'X-Forwarded-For': `10.${randomInt(256)}.${randomInt(256)}.${randomInt(1, 255)}` });
    },

    problems: [async ({ context, allowedErrors }, use) => {
        const problems = [];
        await context.exposeFunction('reportPolicyViolation', (violation) => problems.push(`policy: ${violation}`));
        await context.addInitScript(() => {
            document.addEventListener('securitypolicyviolation', (event) => {
                window.reportPolicyViolation(`${event.violatedDirective} ${event.blockedURI}`);
            });
        });
        context.on('weberror', (error) => problems.push(`uncaught: ${error.error()}`));
        context.on('console', (message) => {
            // An answer such as 401 is a console error in Chromium, while the app expects and handles it.
            const isAnswerOfApi = message.text().startsWith('Failed to load resource') && message.location().url.includes('/api/v1/');
            if (message.type() === 'error' && !isAnswerOfApi) {
                problems.push(`console: ${message.text()}`);
            }
        });

        await use(problems);

        expect(problems.filter((problem) => !allowedErrors.some((allowed) => problem.includes(allowed)))).toEqual([]);
    }, { auto: true }],
});

export { expect };

/** What the app says an action did. A screen has a status of its own while it loads. */
export const notice = (page) => page.getByRole('status').and(page.locator('.notice-area'));

/** GET /config with `loggedIn` as the answer to GET /me has it, unless the test gives it. */
async function withLoggedIn(config, me, request) {
    const isFailure = typeof config === 'string' || Array.isArray(config);
    if (isFailure || 'loggedIn' in config) {
        return config;
    }
    const answer = typeof me === 'function' ? await me(request) : me;

    return { ...config, loggedIn: !(Array.isArray(answer) && answer[0] === 401) };
}

/**
 * Answers of the API without the API: a path below /api/v1 with a body, a [status, body, headers] list, 'no connection' for
 * a request that fails, or a function that gives one of these.
 */
export async function mockApi(page, answers) {
    const calls = [];
    await page.route('**/api/v1/**', async (route) => {
        const request = route.request();
        const url = new URL(request.url());
        const key = `${request.method()} ${url.pathname.replace('/api/v1', '')}`;
        const known = { 'GET /config': CONFIG, 'GET /manifest.webmanifest': {}, ...answers };
        calls.push({ key, query: url.search, body: request.postDataJSON(), headers: request.headers() });
        if (!(key in known)) {
            throw new Error(`The test has no answer for ${key}.`);
        }

        let answer = typeof known[key] === 'function' ? await known[key](request) : known[key];
        if (key === 'GET /config') {
            answer = await withLoggedIn(answer, known['GET /me'], request);
        }
        if (answer === 'no connection') {
            return route.abort('internetdisconnected');
        }
        const [status, body, headers] = Array.isArray(answer) ? answer : [200, answer];

        return route.fulfill({
            status,
            headers,
            contentType: status < 400 ? 'application/json' : 'application/problem+json',
            body: status === 204 ? undefined : JSON.stringify(body),
        });
    });

    return calls;
}

/** Holds back the answer to a request until the test releases it. Comes after mockApi(), which otherwise answers first. */
export async function hold(page, address) {
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route(address, async (route) => { await held; await route.fallback(); }, { times: 1 });

    return release;
}

/** Clicks twice while the app waits for the answer to the first click, however slow the machine is. */
export async function clickTwice(page, target) {
    let release;
    const bothClicks = new Promise((resolve) => { release = resolve; });
    await page.route('**/api/v1/**', async (route) => {
        await bothClicks;
        await route.fallback();
    });
    await target.dblclick();
    release();
}

/** Presses Enter in a field that has the focus, and gives how often the field gets the focus after that. */
export async function enterAndCountFocus(field) {
    await field.evaluate((element) => {
        element.dataset.timesFocused = '0';
        element.addEventListener('focus', () => { element.dataset.timesFocused = String(Number(element.dataset.timesFocused) + 1); });
    });
    await field.page().keyboard.press('Enter');

    return () => field.evaluate((element) => Number(element.dataset.timesFocused));
}

/** Every tap area is at least 44 by 44 pixels, except a link within a sentence. */
async function expectTapAreas(page) {
    const small = await page.locator('a, button, input').evaluateAll((elements) => elements
        .filter((element) => element.offsetParent !== null || element.getClientRects().length > 0)
        .map((element) => ({ name: element.getAttribute('aria-label') || element.textContent.trim() || element.id, box: element.getBoundingClientRect() }))
        .filter(({ box }) => Math.round(box.height) < 44 || Math.round(box.width) < 44)
        .map(({ name, box }) => `${name}: ${Math.round(box.width)} by ${Math.round(box.height)}`));

    expect(small, 'tap areas under 44 pixels').toEqual([]);
}

/** On a Mac, Safari reaches links with Option+Tab unless a setting says otherwise. */
export function tabKey(page, key = 'Tab') {
    return page.context().browser().browserType().name() === 'webkit' ? `Alt+${key}` : key;
}

/** Walks to an element with Tab, or back to it with Shift+Tab, as somebody without a mouse does. */
export async function tabTo(page, target, key = 'Tab') {
    for (let presses = 0; presses < 12; presses++) {
        await page.keyboard.press(tabKey(page, key));
        if (await target.evaluate((element) => element === document.activeElement)) {
            return;
        }
    }
    throw new Error('The keyboard does not reach the target.');
}

/** axe-core measures only the part of a button that the tab bar leaves visible, so tap areas have a check of their own. */
export async function expectAccessible(page) {
    await expectTapAreas(page);
    const result = await new AxeBuilder({ page }).withTags(WCAG).disableRules('target-size').analyze();

    expect(result.violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(' ')).join(', ')}`)).toEqual([]);
}

/** WCAG 1.4.10 and 1.4.4: nothing scrolls sideways, at the width of the screen and with text at twice its size. */
export async function expectReflow(page) {
    const overflow = () => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(await overflow(), 'sideways scroll').toBeLessThanOrEqual(0);

    // Twice the size on the screen, also when a member chose a larger one.
    await page.evaluate(() => {
        const size = parseFloat(getComputedStyle(document.documentElement).fontSize);
        document.documentElement.style.setProperty('font-size', `${2 * size}px`);
    });
    expect(await overflow(), 'sideways scroll with text at 200%').toBeLessThanOrEqual(0);
    await page.evaluate(() => document.documentElement.style.removeProperty('font-size'));
}
