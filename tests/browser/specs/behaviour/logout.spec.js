import { CONFIG, expect, hold, mockApi, tabTo, test } from '../../support/test.js';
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

test('a request that waits is cancelled before the logout goes out', async ({ page }) => {
    await mockSession(page);
    await page.route('**/api/v1/staffing-gaps*', () => {});
    // The page keeps the order itself: the events of a browser about two requests may come in any order.
    await page.addInitScript(() => {
        const send = window.fetch;
        window.steps = [];
        window.fetch = (url, options) => {
            const name = String(url).split('/api/v1')[1]?.split('?')[0];
            window.steps.push(`${name} sent`);
            options?.signal?.addEventListener('abort', () => window.steps.push(`${name} cancelled`));

            return send(url, options);
        };
    });
    await page.goto('/app/');
    await page.getByRole('link', { name: /Mijn account/ }).click();

    await logOut(page).click();

    await expect(heading(page, 'Inloggen')).toBeVisible();
    const steps = await page.evaluate(() => window.steps.filter((step) => /cancelled|logout/.test(step)));
    expect(steps).toEqual(['/staffing-gaps cancelled', '/auth/logout sent']);
});

/** Opens the account of a member without a language, whose app saves that of the phone at the start: a change that waits. */
async function openAccountDuringChange(page, savedLanguage) {
    let member = { ...MARY, language: null };
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'PATCH /me': () => savedLanguage,
        'POST /auth/logout': () => { member = null; return [204]; },
    });
    await page.goto('/app/#/account');
    await expect(heading(page, 'Mijn account')).toBeVisible();
    await expect.poll(() => calls.some(({ key }) => key === 'PATCH /me')).toBe(true);

    return calls;
}

test('a logout goes out after the change that is being saved', async ({ page }) => {
    let save;
    const calls = await openAccountDuringChange(page, new Promise((resolve) => { save = resolve; }));
    const cancelled = [];
    page.on('requestfailed', (request) => cancelled.push(request.url()));

    await logOut(page).click();
    await page.evaluate(() => new Promise((resolve) => { setTimeout(resolve, 200); }));
    expect(logouts(calls)).toHaveLength(0);
    save([204]);

    await expect(heading(page, 'Inloggen')).toBeVisible();
    expect(logouts(calls)).toHaveLength(1);
    expect(cancelled).toEqual([]);
});

test('a change without an answer holds up a logout for ten seconds at most', async ({ page }) => {
    await page.clock.install();
    const calls = await openAccountDuringChange(page, new Promise(() => {}));

    await logOut(page).click();
    await page.clock.runFor(9_000);
    expect(logouts(calls)).toHaveLength(0);
    await page.clock.runFor(1_000);

    await expect(heading(page, 'Inloggen')).toBeVisible();
    expect(logouts(calls)).toHaveLength(1);
});

/** Opens Start during a logout that the test answers, and gives what the API got and how to answer. */
async function openStartDuringLogout(page, answer) {
    let member = MARY;
    const { 'GET /me/rounds': rounds, 'GET /staffing-gaps': gaps } = startAnswers();
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'GET /me/rounds': (request) => (member ? rounds(request) : NO_SESSION),
        'GET /staffing-gaps': () => (member ? gaps : NO_SESSION),
        'POST /auth/logout': () => { member = answer[0] === 204 ? null : MARY; return answer; },
    });
    await page.goto('/app/#/account');
    const answerLogout = await hold(page, '**/api/v1/auth/logout');
    await logOut(page).click();
    await page.getByRole('link', { name: 'Start' }).click();
    await expect(heading(page, /^Goede/)).toBeVisible();
    await page.evaluate(() => new Promise((resolve) => { setTimeout(resolve, 200); }));

    return { calls, answerLogout };
}

const gapsAsked = (calls) => calls.filter(({ key }) => key.startsWith('GET /staffing-gaps'));

test('a screen opened during a slow logout asks for nothing until the logout is answered', async ({ page }) => {
    const { calls, answerLogout } = await openStartDuringLogout(page, [204]);
    expect(gapsAsked(calls)).toHaveLength(0);

    answerLogout();

    await expect(heading(page, 'Inloggen')).toBeVisible();
    await expect.poll(() => gapsAsked(calls)).toHaveLength(1);
    await expect(page.getByRole('alert')).toHaveCount(0);
    await expect(page.getByText('Je bent een tijd niet actief geweest.')).toHaveCount(0);
});

test('a screen opened during a logout that fails gets its data', async ({ page }) => {
    const { answerLogout } = await openStartDuringLogout(page, [500, {}]);

    answerLogout();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('only the account offers to log out', async ({ page }) => {
    await mockSession(page);

    await page.goto('/app/#/calendar');

    await expect(heading(page, 'Kalender')).toBeVisible();
    await expect(logOut(page)).toHaveCount(0);
});

/** An answer that is given when its request number `number` comes, and arrives after `release()`. */
function lateAnswer(answer, number) {
    let [asked, release, count] = [null, null, 0];
    const isAsked = new Promise((resolve) => { asked = resolve; });
    const isReleased = new Promise((resolve) => { release = resolve; });

    return {
        isAsked,
        release,
        answer: async () => {
            count += 1;
            const given = answer();
            if (count === number) {
                asked();
                await isReleased;
            }

            return given;
        },
    };
}

/** Two tabs of one browser, which share the session. */
async function openTwoTabs(page, context) {
    const other = await context.newPage();
    let member = MARY;
    const answers = {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'PATCH /me': NO_SESSION,
        'POST /auth/logout': () => { member = null; return [204]; },
        'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
        'POST /auth/login': () => { member = { ...MARY, id: '019a8b3c-0000-7000-8000-0000000000aa', displayName: 'Peter', email: 'peter@example.org' }; return [204]; },
    };
    await mockApi(page, answers);
    await mockApi(other, answers);
    await other.goto('/app/#/account/details');
    await expect(other.getByText('mary@example.org')).toBeVisible();
    await page.goto('/app/#/account');
    await expect(heading(page, 'Mijn account')).toBeVisible();

    return other;
}

test('a logout leaves nothing of the walker in another tab, or on the device', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);

    await logOut(page).click();

    await expect(heading(other, 'Inloggen')).toBeVisible();
    await expect(other).toHaveURL(/#\/login$/);
    await expect(other.getByLabel('E-mailadres')).toHaveValue('');
    await expect(other.locator('body')).not.toContainText('mary@example.org');
    expect(await page.evaluate(() => localStorage.length)).toBe(0);
});

test('a logout empties the login page that another tab shows after the end of the session', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);
    await other.getByLabel('Telefoonnummer').fill('099 123 45 67');
    await other.getByRole('button', { name: /Opslaan/ }).click();
    await expect(other.getByLabel('E-mailadres')).toHaveValue('mary@example.org');

    await logOut(page).click();

    await expect(other.getByLabel('E-mailadres')).toHaveValue('');
    await expect(other.getByText('Je bent een tijd niet actief geweest.')).toHaveCount(0);
});

test('a logout while another tab opens the page of the member leaves nothing of them there', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);
    await other.getByLabel('Telefoonnummer').fill('099 123 45 67');
    await other.getByRole('button', { name: /Opslaan/ }).click();
    await expect(other.getByLabel('E-mailadres')).toHaveValue('mary@example.org');
    const asked = other.waitForRequest('**/api/v1/config*');
    const release = await hold(other, '**/api/v1/config*');
    await other.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
    await other.getByRole('button', { name: 'Inloggen' }).click();
    await asked;

    await logOut(page).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();
    const late = other.waitForResponse('**/api/v1/config*');
    release();
    await (await late).finished();
    await other.evaluate(() => new Promise((resolve) => { requestAnimationFrame(() => requestAnimationFrame(resolve)); }));

    await expect(heading(other, 'Inloggen')).toBeVisible();
    await expect(other).toHaveURL(/#\/login$/);
    await expect(other.getByLabel('E-mailadres')).toHaveValue('');
    await expect(other.getByLabel('Wachtwoord', { exact: true })).toHaveValue('');
    const askedForCode = other.waitForRequest('**/api/v1/auth/login-code');
    await other.getByLabel('E-mailadres').fill('peter@example.org');
    await other.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await askedForCode;
});

test('a logout empties what somebody typed on the login page of another tab', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);
    await other.getByLabel('Telefoonnummer').fill('099 123 45 67');
    await other.getByRole('button', { name: /Opslaan/ }).click();
    await other.getByLabel('E-mailadres').fill('mary.vermeer@example.org');
    await other.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');

    await logOut(page).click();

    await expect(other.getByLabel('E-mailadres')).toHaveValue('');
    await expect(other.getByLabel('Wachtwoord', { exact: true })).toHaveValue('');
});

for (const [what, held, number, me] of [
    ['the member', 'GET /me', 1, MARY],
    ['the settings in their language', 'GET /config', 2, { ...MARY, language: 'en' }],
]) {
    test(`a logout while another tab starts and waits for ${what} leads that tab to the login page`, async ({ page, context }) => {
        const other = await context.newPage();
        let member = me;
        const answers = {
            ...startAnswers(),
            'GET /me': () => member || NO_SESSION,
            'GET /config': () => ({ ...CONFIG, loggedIn: member !== null }),
            'POST /auth/logout': () => { member = null; return [204]; },
        };
        const late = lateAnswer(answers[held], number);
        await mockApi(page, answers);
        await mockApi(other, { ...answers, [held]: late.answer });
        await page.goto('/app/#/account');
        await expect(heading(page, /Mijn account|My account/)).toBeVisible();
        await other.goto('/app/#/account/details');
        await late.isAsked;

        await page.getByRole('button', { name: /Uitloggen|Log out/ }).click();
        await expect(heading(page, 'Inloggen')).toBeVisible();
        late.release();

        await expect(heading(other, 'Inloggen')).toBeVisible();
        await expect(other).toHaveURL(/#\/login$/);
        await expect(other.getByLabel('E-mailadres')).toHaveValue('');
    });
}

test('a logout while another tab starts on an invitation leaves the invitation there', async ({ page, context }) => {
    const other = await context.newPage();
    let member = MARY;
    const answers = {
        ...startAnswers(),
        'GET /me': () => member || NO_SESSION,
        'GET /config': () => ({ ...CONFIG, loggedIn: member !== null }),
        'POST /auth/logout': () => { member = null; return [204]; },
    };
    const late = lateAnswer(answers['GET /me'], 1);
    await mockApi(page, answers);
    await mockApi(other, { ...answers, 'GET /me': late.answer });
    await page.goto('/app/#/account');
    await expect(heading(page, 'Mijn account')).toBeVisible();
    await other.goto('/app/#/welcome/an-invitation');
    await late.isAsked;

    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();
    late.release();

    await expect(heading(other, /Welkom/)).toBeVisible();
    await expect(other).toHaveURL(/#\/welcome\//);
});

test('a logout leaves an invitation that another tab shows, without the details of the walker', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);
    await other.goto('/app/#/welcome/an-invitation');
    await expect(other.getByText('mary@example.org')).toBeVisible();

    await logOut(page).click();

    await expect(other.getByRole('button', { name: 'Inloggen' })).toBeVisible();
    await expect(other).toHaveURL(/#\/welcome\//);
    await expect(other.locator('body')).not.toContainText('mary@example.org');
});

test('a tab that a logout emptied follows the next login', async ({ page, context }) => {
    const other = await openTwoTabs(page, context);
    await logOut(page).click();
    await expect(heading(other, 'Inloggen')).toBeVisible();

    await page.getByLabel('E-mailadres').fill('peter@example.org');
    await page.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(heading(other, /Peter/)).toBeVisible();
});
