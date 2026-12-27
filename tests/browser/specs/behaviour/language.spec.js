import { CONFIG, expect, mockApi, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const NO_SESSION = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
const TEXTS = {
    nl: { login: 'Inloggen', email: 'E-mailadres', password: 'Wachtwoord', account: 'Mijn account', logOut: 'Uitloggen' },
    en: { login: 'Log in', email: 'Email address', password: 'Password', account: 'My account', logOut: 'Log out' },
};

const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const pageLanguage = (page) => page.locator('html');
const languagesOfConfig = (calls) => calls.filter(({ key }) => key === 'GET /config').map(({ headers }) => headers['accept-language']);
const keptLanguages = (calls) => calls.filter(({ key }) => key === 'PATCH /me').map(({ body }) => body);

/** An API that knows no member until a login and none after a logout; only a member gets the version. */
async function mockLogin(page, me, answers = {}) {
    let member = null;

    return mockApi(page, {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'GET /config': () => ({ ...CONFIG, version: member && 'v4.0.0' }),
        'POST /auth/login': () => { member = me; return [204]; },
        'POST /auth/logout': () => { member = null; return [204]; },
        'PATCH /me': [204],
        ...answers,
    });
}

async function logIn(page, texts) {
    await page.getByLabel(texts.email).fill('mary@example.org');
    await page.getByLabel(texts.password, { exact: true }).fill('lantern bicycle harbour');
    await page.getByRole('button', { name: texts.login, exact: true }).click();
}

for (const [locale, language, other] of [['nl-NL', 'nl', 'en'], ['nl-BE', 'nl', 'en'], ['en-US', 'en', 'nl'], ['fr-FR', 'en', 'nl']]) {
    test.describe(`on a phone in ${locale}`, () => {
        test.use({ locale });

        test('a visitor reads the language of the phone, whatever that of the association', async ({ page }) => {
            const calls = await mockApi(page, { 'GET /config': { ...CONFIG, language: other }, 'GET /me': NO_SESSION });

            await page.goto('/app/');

            await expect(heading(page, TEXTS[language].login)).toBeVisible();
            await expect(pageLanguage(page)).toHaveAttribute('lang', language);
            expect(languagesOfConfig(calls)).toEqual([language]);
        });

        test('a member who is logged in reads their own language, and gets the settings in it', async ({ page }) => {
            const calls = await mockApi(page, startAnswers({ me: { ...MARY, language: other } }));

            await page.goto('/app/#/account');

            await expect(heading(page, TEXTS[other].account)).toBeVisible();
            await expect(pageLanguage(page)).toHaveAttribute('lang', other);
            expect(languagesOfConfig(calls)).toEqual([language, other]);
            expect(keptLanguages(calls)).toEqual([]);
        });

        test('a login leads to the language of the member, and the app fetches what only a member gets', async ({ page }) => {
            const calls = await mockLogin(page, { ...MARY, language: other });
            await page.goto('/app/#/account');

            await logIn(page, TEXTS[language]);

            await expect(heading(page, TEXTS[other].account)).toBeFocused();
            await expect(pageLanguage(page)).toHaveAttribute('lang', other);
            await expect(page.getByText('v4.0.0')).toBeVisible();
            expect(languagesOfConfig(calls)).toEqual([language, other]);
            expect(keptLanguages(calls)).toEqual([]);
        });

        test('the first login keeps the language of the phone for the member', async ({ page }) => {
            const calls = await mockLogin(page, { ...MARY, language: null });
            await page.goto('/app/#/account');

            await logIn(page, TEXTS[language]);

            await expect(heading(page, TEXTS[language].account)).toBeVisible();
            await expect.poll(() => keptLanguages(calls)).toEqual([{ language }]);
        });

        test('a visitor reads the language of the phone after a member logged out', async ({ page }) => {
            await mockLogin(page, { ...MARY, language: other });
            await page.goto('/app/#/account');
            await logIn(page, TEXTS[language]);

            await page.getByRole('button', { name: TEXTS[other].logOut }).click();

            await expect(heading(page, TEXTS[language].login)).toBeVisible();
            await expect(pageLanguage(page)).toHaveAttribute('lang', language);
        });
    });
}

test('a member whose language is that of the phone gets the settings in one request', async ({ page }) => {
    const calls = await mockApi(page, startAnswers());

    await page.goto('/app/#/account');

    await expect(heading(page, 'Mijn account')).toBeVisible();
    expect(languagesOfConfig(calls)).toEqual(['nl']);
});

test('a language that could not be kept is told to nobody, and is tried at the next start', async ({ page }) => {
    let answer = [500, {}];
    const calls = await mockApi(page, { ...startAnswers({ me: { ...MARY, language: null } }), 'PATCH /me': () => answer });
    await page.goto('/app/#/account');
    await expect(heading(page, 'Mijn account')).toBeVisible();
    await expect.poll(() => keptLanguages(calls)).toEqual([{ language: 'nl' }]);
    await expect(page.getByRole('alert')).toHaveCount(0);

    answer = [204];
    await page.reload();

    await expect.poll(() => keptLanguages(calls)).toEqual([{ language: 'nl' }, { language: 'nl' }]);
});

test('a session that ended asks to log in in the language of the phone', async ({ page }) => {
    await page.clock.install();
    let gaps = { gaps: [] };
    await mockApi(page, { ...startAnswers({ me: { ...MARY, language: 'en' } }), 'GET /staffing-gaps': () => gaps });
    await page.goto('/app/');
    await expect(page.getByRole('region', { name: 'Buddy needed' })).toBeVisible();
    gaps = NO_SESSION;

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(page.getByText('Je bent een tijd niet actief geweest.')).toBeVisible();
});

// In between, the page of the login would show in the other language, and its heading would take the focus.
test('a login that changes the language shows no other page on the way', async ({ page }) => {
    await mockLogin(page, { ...MARY, language: 'en' });
    await page.goto('/app/#/account');
    await expect(heading(page, 'Inloggen')).toBeVisible();
    await page.evaluate(() => {
        window.titles = [];
        new MutationObserver(() => window.titles.push(document.title)).observe(document.head, { childList: true, subtree: true, characterData: true });
    });

    await logIn(page, TEXTS.nl);

    await expect(heading(page, 'My account')).toBeVisible();
    expect(await page.evaluate(() => window.titles)).toEqual(['My account - Neighbourhood Watch Example']);
});
