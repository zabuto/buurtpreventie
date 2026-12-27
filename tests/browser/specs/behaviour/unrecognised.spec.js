import { CONFIG, expect, mockApi, tabTo, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const FAILURE = [500, {}];
const NO_SESSION = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
const LOGO = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="8" height="8"/%3E';

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Hier liep iets mis' });
const retry = (page) => page.getByRole('button', { name: 'Opnieuw proberen' });
const topBar = (page) => page.locator('.top-bar');
const bottomBar = (page) => page.locator('.tabs');
const heightOf = async (bar) => (await bar.boundingBox()).height;

/** The app gets its settings, and an answer to who is logged in that says nothing. */
async function openUnrecognised(page, answers = {}) {
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /config': { ...CONFIG, logoUrl: LOGO, privacyUrl: 'https://example.org/privacy' },
        'GET /me': FAILURE,
        ...answers,
    });
    await page.goto('/app/');
    await expect(heading(page)).toBeVisible();

    return calls;
}

test('somebody the app cannot recognise reads what went wrong, what to do and whom to call', async ({ page }) => {
    await openUnrecognised(page);

    await expect(page.getByRole('main').locator('h1, p, button')).toHaveText([
        'Hier liep iets mis',
        'Deze pagina nam een verkeerde afslag.',
        'Tik op "Opnieuw proberen". Lukt het dan nog niet? Kom later terug.',
        'Opnieuw proberen',
        'Lukt het niet? Vraag het je coördinator.',
        'Spoed of gevaar? Bel direct 112.',
    ]);
});

test('the page for somebody the app cannot recognise tells nothing of an association or a member', async ({ page }) => {
    await openUnrecognised(page);

    await expect(topBar(page)).toHaveText('Buurtpreventie');
    await expect(page).toHaveTitle('Hier liep iets mis');
    await expect(page.locator('body')).not.toContainText(CONFIG.associationShortName);
    await expect(page.locator('img, .avatar')).toHaveCount(0);
});

test('the page for somebody the app cannot recognise has no link, so none to SOS and contact', async ({ page }) => {
    await openUnrecognised(page);

    await expect(page.locator('a')).toHaveCount(0);
});

test('the bar at the bottom is empty and hidden from a screen reader when the app cannot recognise somebody', async ({ page }) => {
    await openUnrecognised(page);

    await expect(bottomBar(page)).toBeVisible();
    await expect(bottomBar(page)).toHaveAttribute('aria-hidden', 'true');
    await expect(bottomBar(page)).toBeEmpty();
});

test('the bars are as high for somebody the app cannot recognise as for a member', async ({ page }) => {
    await openUnrecognised(page);
    const heights = [await heightOf(topBar(page)), await heightOf(bottomBar(page))];

    await page.unrouteAll();
    await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': FAILURE });
    await page.reload();
    await expect(page.getByRole('navigation', { name: 'Hoofdmenu' })).toBeVisible();
    await expect(heading(page)).toBeVisible();

    expect(heights).toEqual([await heightOf(topBar(page)), await heightOf(bottomBar(page))]);
});

test('"Try again" loads the page that somebody the app could not recognise asked for', async ({ page }) => {
    let me = FAILURE;
    await openUnrecognised(page, { 'GET /me': () => me });
    me = MARY;

    await retry(page).click();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Hoofdmenu' })).toBeVisible();
});

test('an earlier try that fails late leaves the page that a later try loaded', async ({ page }) => {
    let me = FAILURE;
    let fail;
    const calls = await openUnrecognised(page, { 'GET /config': { ...CONFIG, loggedIn: true }, 'GET /me': () => me });
    me = new Promise((resolve) => { fail = () => resolve('no connection'); });
    await retry(page).click();
    await expect.poll(() => calls.filter(({ key }) => key === 'GET /me').length).toBe(2);
    const early = page.waitForEvent('requestfailed', (request) => request.url().endsWith('/api/v1/me'));
    me = MARY;
    await retry(page).click();
    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();

    fail();
    await early;
    await page.evaluate(() => new Promise((resolve) => { requestAnimationFrame(() => requestAnimationFrame(resolve)); }));

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('somebody the app could not recognise reaches Start with the keyboard alone', async ({ page }) => {
    let me = FAILURE;
    await openUnrecognised(page, { 'GET /me': () => me });
    me = MARY;

    await tabTo(page, retry(page));
    await expect(retry(page)).toHaveCSS('outline-style', 'solid');
    await page.keyboard.press('Space');

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('a visitor keeps the page of a visitor while "Try again" waits for an answer', async ({ page }) => {
    let config = FAILURE;
    let me = NO_SESSION;
    const calls = await mockApi(page, { 'GET /config': () => config, 'GET /me': () => me });
    await page.goto('/app/');
    await expect(heading(page)).toBeVisible();
    await expect(page.getByRole('contentinfo')).toContainText('Bel direct 112.');
    config = { ...CONFIG, loggedIn: true };
    me = new Promise(() => {});

    await retry(page).click();

    await expect.poll(() => calls.filter(({ key }) => key === 'GET /me').length).toBe(2);
    await expect(page.locator('.brand-name')).toHaveText(CONFIG.associationShortName);
    await expect(page.getByRole('contentinfo')).toContainText('Bel direct 112.');
    await expect(topBar(page)).toHaveCount(0);
});

test('a visitor whom the app cannot recognise after "Try again" gets the page without an association', async ({ page }) => {
    let config = FAILURE;
    let me = NO_SESSION;
    await mockApi(page, { 'GET /config': () => config, 'GET /me': () => me });
    await page.goto('/app/');
    await expect(page.getByRole('contentinfo')).toBeVisible();
    config = { ...CONFIG, loggedIn: true };
    let answer;
    me = new Promise((resolve) => { answer = resolve; });
    await retry(page).click();
    await expect(page.locator('.brand-name')).toHaveText(CONFIG.associationShortName);

    answer(FAILURE);

    await expect(topBar(page)).toHaveText('Buurtpreventie');
    await expect(page.locator('.brand-name')).toHaveCount(0);
});
