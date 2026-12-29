import { createWalker } from '../../support/backend.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, mockApi, tabTo, test } from '../../support/test.js';

const ROWS = [{ name: 'Gemeente', link: 'https://example.org/melden', explanation: 'Voor overlast' }];
const refused = (code, status) => [status, { type: `urn:buurtpreventie:problem:${code}` }];

const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const radio = (page, name) => page.getByRole('radio', { name, exact: true });
const pageLanguage = (page) => page.locator('html');
const changed = (calls) => calls.filter(({ key }) => key === 'PATCH /me').map(({ body }) => body);

/** An API that keeps the language it gets, and answers GET /config with what a member sees. */
async function openLanguage(page, answers = {}) {
    let member = { ...MARY };
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /config': { ...CONFIG, contactLinks: ROWS, version: 'v4.0.0' },
        'GET /me': () => member,
        'PATCH /me': (request) => {
            member = { ...member, ...request.postDataJSON() };

            return [204];
        },
        ...answers,
    });
    await page.goto('/app/#/account/language');
    await expect(heading(page, 'Taal')).toBeVisible();

    return calls;
}

test('a choice counts at once, for the whole screen, and is kept for the member', async ({ page }) => {
    const calls = await openLanguage(page);
    await expect(radio(page, 'Nederlands')).toBeChecked();

    // Safari gives a radio no focus on a click, so the focus and the choice come from the keyboard.
    await radio(page, 'English').focus();
    await page.keyboard.press('Space');

    await expect(heading(page, 'Language')).toBeVisible();
    await expect(page.getByText('The language of the app and of the emails you get.')).toBeVisible();
    await expect(page.getByRole('banner').getByRole('link', { name: 'My account', exact: true })).toBeVisible();
    await expect(page.getByRole('navigation').getByRole('link')).toHaveText(['Start', 'Calendar', 'My rounds']);
    await expect(pageLanguage(page)).toHaveAttribute('lang', 'en');
    await expect(page).toHaveTitle('Language - Neighbourhood Watch Example');
    // The heading stays without the focus, so a member who uses the keyboard stays among the choices.
    await expect(radio(page, 'English')).toBeFocused();
    expect(changed(calls)).toEqual([{ language: 'en' }]);
    expect(calls.filter(({ key }) => key === 'GET /config').at(-1).headers['accept-language']).toBe('en');
});

test('a choice holds after a reload', async ({ page }) => {
    await openLanguage(page);
    await radio(page, 'English').check();
    await expect(heading(page, 'Language')).toBeVisible();

    await page.reload();

    await expect(heading(page, 'Language')).toBeVisible();
    await expect(radio(page, 'English')).toBeChecked();
});

test('each language names itself for a screen reader', async ({ page }) => {
    await openLanguage(page);

    await expect(page.locator('label', { hasText: 'Nederlands' })).toHaveAttribute('lang', 'nl');
    await expect(page.locator('label', { hasText: 'English' })).toHaveAttribute('lang', 'en');
});

test('the rows under "Contact and reporting" stay as the association wrote them', async ({ page }) => {
    await openLanguage(page);
    await radio(page, 'English').check();
    await expect(heading(page, 'Language')).toBeVisible();

    await page.goto('/app/#/help');

    const row = page.getByRole('region', { name: 'Contact and reporting' }).getByRole('link');
    await expect(row).toContainText('Gemeente');
    await expect(row).toContainText('Voor overlast');
    await expect(row.getByText('Gemeente')).toHaveAttribute('lang', 'nl');
});

for (const [state, more, message] of [
    ['saving fails', { 'PATCH /me': [500, {}] }, 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection to save it', { 'PATCH /me': 'no connection' }, 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the language stays as it was when ${state}`, async ({ page }) => {
        await openLanguage(page, more);

        await radio(page, 'English').click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(radio(page, 'Nederlands')).toBeChecked();
        await expect(heading(page, 'Taal')).toBeVisible();
        await expect(pageLanguage(page)).toHaveAttribute('lang', 'nl');
    });
}

test.describe('without the texts of the other language', () => {
    test.use({ allowedErrors: ['ERR_INTERNET_DISCONNECTED'] });

    test('nothing is saved, and the member reads that there is no internet', async ({ page }) => {
        const calls = await openLanguage(page);
        await page.route('**/i18n/en.json', (route) => route.abort('internetdisconnected'));

        await radio(page, 'English').click();

        await expect(page.getByRole('alert')).toHaveText('Geen internet. Probeer het opnieuw als je weer internet hebt.');
        await expect(radio(page, 'Nederlands')).toBeChecked();
        await expect(pageLanguage(page)).toHaveAttribute('lang', 'nl');
        expect(changed(calls)).toEqual([]);
    });
});

test('a session that ended while choosing asks to log in', async ({ page }) => {
    await openLanguage(page, { 'PATCH /me': refused('unauthorized', 401) });

    await radio(page, 'English').click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('the last choice of a member who changes their mind is the one that counts', async ({ page }) => {
    const calls = await openLanguage(page);
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route('**/i18n/en.json', async (route) => {
        await held;
        await route.fallback();
    });
    await radio(page, 'English').check();
    await radio(page, 'Nederlands').check();

    release();

    await expect.poll(() => changed(calls)).toEqual([{ language: 'en' }, { language: 'nl' }]);
    await expect(heading(page, 'Taal')).toBeVisible();
    await expect(radio(page, 'Nederlands')).toBeChecked();
});

// The settings in the other language are those of a member; a visitor must not get them.
test('a member who logs out while the choice is on its way reads the language of the phone', async ({ page }) => {
    const calls = await openLanguage(page, { 'POST /auth/logout': [204] });
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route('**/i18n/en.json', async (route) => {
        await held;
        await route.fallback();
    });
    await radio(page, 'English').click();
    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();

    release();

    await expect.poll(() => changed(calls)).toEqual([{ language: 'en' }]);
    await expect(heading(page, 'Inloggen')).toBeVisible();
    await expect(pageLanguage(page)).toHaveAttribute('lang', 'nl');
});

test('a walker chooses English with the keyboard, which the app keeps', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/language');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.keyboard.press('Enter');
    await expect(heading(page, 'Taal')).toBeFocused();

    await tabTo(page, radio(page, 'Nederlands'));
    await page.keyboard.press('ArrowDown');

    await expect(heading(page, 'Language')).toBeVisible();
    await expect(radio(page, 'English')).toBeFocused();
    await page.reload();
    await expect(heading(page, 'Language')).toBeVisible();
    await expect(radio(page, 'English')).toBeChecked();
});
