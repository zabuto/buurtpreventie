import { expect, mockApi, tabTo, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const NO_SESSION = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const logOut = (page) => page.getByRole('button', { name: 'Uitloggen' });
const logouts = (calls) => calls.filter(({ key }) => key === 'POST /auth/logout');

/** An API that knows Mary until it answers a logout, and again after a login. */
async function mockSession(page) {
    let member = MARY;

    return mockApi(page, {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'POST /auth/logout': () => { member = null; return [204]; },
        'POST /auth/login': () => { member = MARY; return [204]; },
    });
}

test('a walker logs out with the keyboard and gets an empty login page', async ({ page }) => {
    const calls = await mockSession(page);
    await page.goto('/app/#/account');
    await expect(heading(page, 'Mijn account')).toBeVisible();

    await tabTo(page, logOut(page));
    await page.keyboard.press('Enter');

    await expect(heading(page, 'Inloggen')).toBeFocused();
    await expect(page.getByLabel('E-mailadres')).toHaveValue('');
    await expect(page.getByText('Je bent een tijd niet actief geweest.')).toHaveCount(0);
    expect(logouts(calls)).toHaveLength(1);
});

test('the next login after a logout leads to Start, not to the account', async ({ page }) => {
    await mockSession(page);
    await page.goto('/app/#/account');
    await logOut(page).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();

    await page.getByLabel('E-mailadres').fill('mary@example.org');
    await page.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('the back button after a logout does not show a page of the walker', async ({ page }) => {
    await mockSession(page);
    await page.goto('/app/#/calendar');
    await page.getByRole('link', { name: /Mijn account/ }).click();
    await logOut(page).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();

    await page.goBack();

    await expect(page).toHaveURL(/#\/calendar$/);
    await expect(heading(page, 'Inloggen')).toBeVisible();
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Je bent nog ingelogd. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Je bent nog ingelogd. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`a logout says that the walker is logged in when ${state}, and works the next time`, async ({ page }) => {
        let logout = answer;
        await mockApi(page, { ...startAnswers(), 'POST /auth/logout': () => logout });
        await page.goto('/app/#/account');

        await logOut(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(heading(page, 'Mijn account')).toBeVisible();
        logout = [204];
        await logOut(page).click();
        await expect(heading(page, 'Inloggen')).toBeVisible();
    });
}

test('a second tap during a slow logout sends nothing', async ({ page }) => {
    let answerLogout;
    const slowAnswer = new Promise((resolve) => { answerLogout = resolve; });
    await mockSession(page);
    await page.route('**/api/v1/auth/logout', async (route) => {
        await slowAnswer;
        await route.fallback();
    });
    let sent = 0;
    page.on('request', (request) => { sent += request.url().endsWith('/auth/logout') ? 1 : 0; });
    await page.goto('/app/#/account');

    await logOut(page).click();
    await logOut(page).click();
    answerLogout();

    await expect(heading(page, 'Inloggen')).toBeVisible();
    expect(sent).toBe(1);
});

test('only the account offers to log out', async ({ page }) => {
    await mockSession(page);

    await page.goto('/app/#/calendar');

    await expect(heading(page, 'Kalender')).toBeVisible();
    await expect(logOut(page)).toHaveCount(0);
});
