import { CONFIG, expect, mockApi, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const NO_SESSION = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
const FOR_MEMBERS = {
    contact: { name: 'Peter Example', email: 'coordinator@example.org', phone: '099 123 45 67' },
    contactLinks: [{ name: 'Group chat', link: 'https://chat.example.org/invitation', explanation: 'For walkers' }],
    version: 'v4.0.0',
};
const WELCOME = { nl: 'Welkom bij de buurtpreventie.', en: 'Welcome to the neighbourhood watch.' };

const heading = (page, name) => page.getByRole('heading', { level: 1, name });

/** An API with a member whose language is not that of the phone, until the test sets `member` to null. */
async function mockSettings(page, answers = {}) {
    const api = { member: { ...MARY, language: 'en' }, config: null };
    await mockApi(page, {
        ...startAnswers(),
        'GET /me': () => api.member || NO_SESSION,
        'GET /config': (request) => {
            const language = request.headers()['accept-language'];

            return api.config || { ...CONFIG, ...(api.member ? FOR_MEMBERS : {}), welcomeText: [{ language, text: WELCOME[language] }] };
        },
        'POST /auth/logout': () => { api.member = null; return [204]; },
        ...answers,
    });

    return api;
}

/** Which of the texts are anywhere in the values that the app and its screens hold. */
function rememberedTexts(page, texts) {
    return page.evaluate((wanted) => {
        const found = new Set();
        const seen = new Set();
        const queue = [document.querySelector('bp-app')];
        while (queue.length > 0) {
            const value = queue.pop();
            if (typeof value === 'string') {
                wanted.filter((text) => value.includes(text)).forEach((text) => found.add(text));
            } else if (value && typeof value === 'object' && value !== window && !seen.has(value)) {
                seen.add(value);
                queue.push(...Object.values(value));
            }
        }

        return wanted.filter((text) => found.has(text));
    }, texts);
}

const TEXTS_FOR_MEMBERS = ['Peter Example', 'coordinator@example.org', '099 123 45 67', 'https://chat.example.org/invitation', 'v4.0.0'];

/** Every way in which the app finds out that nobody is logged in. */
const ENDINGS = {
    'a logout': async (page) => {
        await page.getByRole('button', { name: 'Log out' }).click();
        await expect(heading(page, 'Inloggen')).toBeVisible();
    },
    'a session that ended': async (page, api) => {
        api.member = null;
        await page.evaluate(() => document.querySelector('bp-app').dispatchEvent(new CustomEvent('session-ended')));
        await expect(heading(page, 'Inloggen')).toBeVisible();
    },
    'a session that ended while the settings could not be fetched': async (page, api) => {
        await page.evaluate(() => document.querySelector('bp-app').dispatchEvent(new CustomEvent('failure', { detail: { error: new Error() } })));
        api.member = null;
        api.config = 'no connection';
        await page.getByRole('button', { name: 'Try again' }).click();
        await expect(heading(page, 'Er ging iets mis')).toBeVisible();
    },
};

for (const [ending, end] of Object.entries(ENDINGS)) {
    test(`the app keeps nothing that only a member gets after ${ending}`, async ({ page }) => {
        const api = await mockSettings(page);
        await page.goto('/app/#/account');
        await expect(page.getByText('v4.0.0')).toBeVisible();
        expect(await rememberedTexts(page, TEXTS_FOR_MEMBERS)).toEqual(TEXTS_FOR_MEMBERS);

        await end(page, api);

        expect(await rememberedTexts(page, TEXTS_FOR_MEMBERS)).toEqual([]);
        expect(await rememberedTexts(page, Object.values(WELCOME))).toEqual([WELCOME.nl]);
    });
}

test('a walker who logs out just before the connection goes gets the login page', async ({ page }) => {
    const api = await mockSettings(page);
    await page.goto('/app/#/account');
    await expect(heading(page, 'My account')).toBeVisible();
    api.config = 'no connection';

    await page.getByRole('button', { name: 'Log out' }).click();

    await expect(heading(page, 'Inloggen')).toBeFocused();
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('an invitation opened after a member logged out shows the standard text in the language of the phone', async ({ page }) => {
    await mockSettings(page);
    await page.goto('/app/#/account');
    await page.getByRole('button', { name: 'Log out' }).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();

    await page.evaluate(() => { location.hash = '#/welcome/bpi_0123456789abcdef'; });

    await expect(page.getByRole('main').getByText(WELCOME.nl)).toHaveAttribute('lang', 'nl');
});
