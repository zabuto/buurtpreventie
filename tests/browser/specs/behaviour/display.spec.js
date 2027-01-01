import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, expectReflow, mockApi, test } from '../../support/test.js';

const LIGHT_PAGE = 'rgb(246, 247, 249)';
const DARK_PAGE = 'rgb(18, 20, 24)';

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Weergave' });
const scheme = (page) => page.getByRole('group', { name: 'Licht of donker' });
const size = (page) => page.getByRole('group', { name: 'Tekstgrootte' });
const choice = (group, name) => group.getByRole('radio', { name, exact: true });
const likePhoneScheme = (page) => scheme(page).getByRole('radio', { name: /^Zoals mijn telefoon/ });
const pageColour = (page) => page.evaluate(() => getComputedStyle(document.body).backgroundColor);
const colourScheme = (page) => page.evaluate(() => getComputedStyle(document.documentElement).colorScheme);
const textSize = (page) => page.evaluate(() => getComputedStyle(document.documentElement).fontSize);

async function openDisplay(page, answers = {}) {
    await mockApi(page, { ...startAnswers(), ...answers });
    await page.goto('/app/#/account/display');
    await expect(heading(page)).toBeVisible();
}

test('the app follows the phone until a member chooses otherwise', async ({ page }) => {
    await openDisplay(page);

    await expect(likePhoneScheme(page)).toBeChecked();
    await expect(likePhoneScheme(page)).toHaveAccessibleName('Zoals mijn telefoon Nu: licht');
    await expect(choice(size(page), 'Zoals mijn telefoon')).toBeChecked();
    expect(await pageColour(page)).toBe(LIGHT_PAGE);
    expect(await textSize(page)).toBe('18px');

    await page.emulateMedia({ colorScheme: 'dark' });

    await expect(likePhoneScheme(page)).toHaveAccessibleName('Zoals mijn telefoon Nu: donker');
    expect(await pageColour(page)).toBe(DARK_PAGE);
});

for (const [phone, name, colour, own] of [['light', 'Donker', DARK_PAGE, 'dark'], ['dark', 'Licht', LIGHT_PAGE, 'light']]) {
    test(`a choice for ${own} counts at once on a phone set to ${phone}, and "Like my phone" undoes it`, async ({ page }) => {
        await page.emulateMedia({ colorScheme: phone });
        await openDisplay(page);
        const before = await pageColour(page);

        await choice(scheme(page), name).check();

        expect(await pageColour(page)).toBe(colour);
        expect(await colourScheme(page)).toBe(own);
        await likePhoneScheme(page).check();
        expect(await pageColour(page)).toBe(before);
    });
}

test('a dark logo stands on white when a member chooses dark on a light phone', async ({ page }) => {
    await page.route('**/logo.svg', (route) => route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="8" height="8"/>' }));
    await openDisplay(page, { 'GET /config': { ...CONFIG, logoUrl: '/app/logo.svg' } });
    await choice(scheme(page), 'Donker').check();

    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('link', { name: 'Start' }).click();

    await expect(page.locator('.logo')).toHaveCSS('background-color', 'rgb(255, 255, 255)');
});

for (const [english, name, pixels] of [['Large', 'Groot', '21px'], ['Extra large', 'Extra groot', '24px']]) {
    test(`"${english}" makes the text ${pixels} at once, and "Like my phone" undoes it`, async ({ page }) => {
        await openDisplay(page);

        await choice(size(page), name).check();

        expect(await textSize(page)).toBe(pixels);
        await choice(size(page), 'Zoals mijn telefoon').check();
        expect(await textSize(page)).toBe('18px');
    });
}

test('a choice holds after a reload and after logging out', async ({ page }) => {
    let member = true;
    await openDisplay(page, {
        'GET /me': () => (member ? startAnswers()['GET /me'] : [401, { type: 'urn:buurtpreventie:problem:unauthorized' }]),
        'POST /auth/logout': () => { member = false; return [204]; },
    });
    await choice(scheme(page), 'Donker').check();
    await choice(size(page), 'Groot').check();

    await page.reload();

    await expect(choice(scheme(page), 'Donker')).toBeChecked();
    await expect(choice(size(page), 'Groot')).toBeChecked();
    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    expect(await pageColour(page)).not.toBe(LIGHT_PAGE);
    expect(await textSize(page)).toBe('21px');
});

// A choice that waits for the app would show the other colours and size for a moment.
test('a choice shows before the app has loaded', async ({ page }) => {
    await openDisplay(page);
    await choice(scheme(page), 'Donker').check();
    await choice(size(page), 'Extra groot').check();
    await page.route('**/js/main.js', () => {});

    await page.reload({ waitUntil: 'commit' });

    await expect(page.locator('html')).toHaveAttribute('data-scheme', 'dark');
    await expect(page.locator('body')).toHaveCSS('background-color', DARK_PAGE);
    expect(await textSize(page)).toBe('24px');
});

test('a browser that refuses storage still shows the choice for this visit', async ({ page }) => {
    await page.addInitScript(() => {
        Object.defineProperty(window, 'localStorage', { get: () => { throw new DOMException('refused', 'SecurityError'); } });
    });
    await openDisplay(page);

    await choice(scheme(page), 'Donker').check();

    expect(await pageColour(page)).toBe(DARK_PAGE);
    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('link', { name: 'Weergave' }).click();
    await expect(choice(scheme(page), 'Donker')).toBeChecked();
});

/**
 * No engine of Playwright is an iPhone, so the browser here says it is one, and app.css gives the body text of the
 * phone as 23 pixels instead of naming the font of iOS.
 */
async function pretendToBeAnIphone(page) {
    await page.addInitScript(() => {
        const supports = CSS.supports.bind(CSS);
        CSS.supports = (...query) => query[0] === '-webkit-touch-callout' || supports(...query);
    });
    await page.route('**/app.css', async (route) => {
        const answer = await route.fetch();
        const css = (await answer.text()).replace('font: -apple-system-body', 'font: 23px sans-serif');
        await route.fulfill({ response: answer, body: css });
    });
}

// The design has 18 pixels where iOS has 17.
for (const [english, name, pixels] of [
    ['Like my phone', 'Zoals mijn telefoon', 23 * 18 / 17],
    ['Extra large', 'Extra groot', 23 * 18 / 17 * 4 / 3],
]) {
    test(`on an iPhone "${english}" starts from the text size of the phone`, async ({ page }) => {
        await pretendToBeAnIphone(page);
        await openDisplay(page);

        await choice(size(page), name).check();

        expect(parseFloat(await textSize(page))).toBeCloseTo(pixels, 1);
    });
}

test('on an iPhone a new text size of the phone counts when the member returns to the app', async ({ page }) => {
    await pretendToBeAnIphone(page);
    await openDisplay(page);

    await page.evaluate(() => {
        const rule = [...document.styleSheets[0].cssRules].find(({ selectorText }) => selectorText === ':root.reads-phone-text');
        rule.style.font = '29px sans-serif';
        document.dispatchEvent(new Event('visibilitychange'));
    });

    expect(parseFloat(await textSize(page))).toBeCloseTo(29 * 18 / 17, 1);
});

test('a browser that is no iPhone keeps its own text size', async ({ page }) => {
    await openDisplay(page);

    expect(await textSize(page)).toBe('18px');
    await expect(page.locator('html')).not.toHaveAttribute('style', /--phone-size/);
});

test.describe('with "Extra large" on a screen of 320 pixels', () => {
    test.use({ viewport: { width: 320, height: 568 } });

    test.beforeEach(async ({ page }) => {
        await page.addInitScript(() => localStorage.setItem('buurtpreventie.text-size', 'extra-large'));
    });

    for (const hash of [
        '#/', '#/calendar', '#/my-rounds', '#/account', '#/account/details', '#/account/details/password',
        '#/account/details/download', '#/account/notifications', '#/account/display', '#/account/language',
        '#/account/integrations', '#/account/integrations/new', '#/account/activity', '#/account/install-app',
        '#/help', '#/handbook', '#/welcome', '#/welcome/0123456789abcdef', '#/unknown',
    ]) {
        test(`${hash} does not scroll sideways, also with text at 200%`, async ({ page }) => {
            await mockApi(page, startAnswers({ me: { ...MARY, recentlyAuthenticated: hash === '#/welcome' } }));

            await page.goto(`/app/${hash}`);

            await expect(page.locator('h1')).toBeVisible();
            expect(await textSize(page)).toBe('24px');
            await expectReflow(page);
        });
    }

    for (const hash of ['#/login', '#/login/code']) {
        test(`${hash} does not scroll sideways for a visitor, also with text at 200%`, async ({ page }) => {
            await page.addInitScript(() => localStorage.setItem('buurtpreventie.code-request', JSON.stringify(
                { challengeId: '0123456789abcdef0123456789abcdef', email: 'mary@example.org', returnTo: '/', requestedAt: Date.now() },
            )));
            await mockApi(page, { 'GET /me': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] });

            await page.goto(`/app/${hash}`);

            await expect(page.locator('h1')).toBeVisible();
            await expectReflow(page);
        });
    }
});
