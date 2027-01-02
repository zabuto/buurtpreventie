import { createWalker, mailedCode } from '../../support/backend.js';
import { CREATED, integration, SECRET } from '../../support/integrations.js';
import { MARY, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { clickTwice, CONFIG, expect, hold, mockApi, tabTo, test } from '../../support/test.js';

const CHALLENGE = '0123456789abcdef0123456789abcdef';
const RECENT = { ...MARY, recentlyAuthenticated: true };
const refused = (code, more = {}, status = 422) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page, name = 'Nieuwe koppeling maken') => page.getByRole('heading', { level: 1, name, exact: true });
const open = (page) => page.getByRole('link', { name: 'Nieuwe koppeling maken' });
const code = (page) => page.getByLabel('Code uit de e-mail');
const confirm = (page) => page.getByRole('button', { name: 'Bevestigen' });
const name = (page) => page.getByLabel('Naam', { exact: true });
const readOnly = (page) => page.getByRole('radio', { name: 'Alleen lezen' });
const readAndChange = (page) => page.getByRole('radio', { name: 'Lezen en wijzigen' });
const until = (page) => page.getByLabel('Werkt tot');
const create = (page) => page.getByRole('button', { name: 'Koppeling maken' });
const secret = (page) => page.getByLabel('Code voor de koppeling');
const back = (page, label = 'Koppelingen') => page.getByRole('banner').getByRole('link', { name: label, exact: true });
const tabs = (page) => page.getByRole('navigation', { name: 'Hoofdmenu' });
const bodies = (calls, key) => calls.filter((call) => call.key === key).map(({ body }) => body);
const asked = (calls) => bodies(calls, 'POST /auth/login-code');
const created = (calls) => bodies(calls, 'POST /me/tokens');

/** The page after a tap on Integrations, on Monday 16 November 2026, 19:00, unless `now` is another moment. */
async function openNewIntegration(page, { now = MONDAY_EVENING, ...answers } = {}) {
    await page.clock.setFixedTime(now);
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /me/tokens': { tokens: [] },
        'POST /auth/login-code': [202, { challengeId: CHALLENGE }],
        'POST /auth/confirm': [204],
        'POST /me/tokens': CREATED,
        ...answers,
    });
    await page.goto('/app/#/account/integrations');
    await open(page).click();

    return calls;
}

/** The form, for a member who logged in just now. */
async function openForm(page, answers = {}) {
    const calls = await openNewIntegration(page, { 'GET /me': RECENT, ...answers });
    await expect(name(page)).toBeVisible();

    return calls;
}

async function openCreated(page, answers) {
    const calls = await openForm(page, answers);
    await name(page).fill('Claude on laptop');
    await create(page).click();
    await expect(secret(page)).toHaveValue(SECRET);

    return calls;
}

test('an integration made after the member left the page leaves the title and the focus of the next page alone', async ({ page }) => {
    await openForm(page);
    const release = await hold(page, '**/api/v1/me/tokens');
    await name(page).fill('Claude on laptop');
    await create(page).click();
    await back(page).click();
    await expect(open(page)).toBeVisible();
    await open(page).focus();

    const late = page.waitForResponse((response) => response.request().method() === 'POST' && response.url().endsWith('/me/tokens'));
    release();
    await (await late).finished();
    await page.evaluate(() => new Promise((resolve) => { requestAnimationFrame(() => requestAnimationFrame(resolve)); }));

    await expect(page).toHaveTitle('Koppelingen - Neighbourhood Watch Example');
    await expect(open(page)).toBeFocused();
});

test('a tap sends one code and asks for it alone, on a page without tabs', async ({ page }) => {
    const calls = await openNewIntegration(page);

    await expect(code(page)).toBeVisible();
    await expect(heading(page)).toBeFocused();
    await expect(page).toHaveTitle('Nieuwe koppeling maken - Neighbourhood Watch Example');
    await expect(page.getByText('Je krijgt een mail op mary@example.org met een code van 8 cijfers. Zo weten we zeker dat jij het bent.')).toBeVisible();
    await expect(tabs(page)).toHaveCount(0);
    await expect(back(page, 'Annuleren')).toHaveAttribute('href', '#/account/integrations');
    await expect(name(page)).toHaveCount(0);
    expect(asked(calls)).toEqual([{ email: 'mary@example.org' }]);
});

test('"Cancel" returns to Integrations', async ({ page }) => {
    const calls = await openNewIntegration(page);

    await back(page, 'Annuleren').click();

    await expect(heading(page, 'Koppelingen')).toBeFocused();
    expect(bodies(calls, 'POST /auth/confirm')).toEqual([]);
});

test('the right code opens the form, on a page with tabs', async ({ page }) => {
    const calls = await openNewIntegration(page);
    await code(page).fill('4829 1375');

    await confirm(page).click();

    await expect(name(page)).toBeVisible();
    await expect(heading(page)).toBeFocused();
    await expect(code(page)).toHaveCount(0);
    await expect(tabs(page)).toBeVisible();
    await expect(back(page)).toHaveAttribute('href', '#/account/integrations');
    expect(bodies(calls, 'POST /auth/confirm')).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
    expect(asked(calls)).toHaveLength(1);
});

test('a wrong code keeps the form closed', async ({ page }) => {
    await openNewIntegration(page, { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 4 }, 401) });
    await code(page).fill('48291375');

    await confirm(page).click();

    await expect(code(page)).toBeFocused();
    await expect(code(page)).toHaveAccessibleDescription('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await expect(name(page)).toHaveCount(0);
});

test('a member who logged in or confirmed just now gets the form at once and no mail', async ({ page }) => {
    let me = MARY;
    const calls = await openNewIntegration(page, {
        'GET /config': { ...CONFIG, loggedIn: true },
        // The app knows this member from before the login on another page.
        'GET /me': () => { const answer = me; me = RECENT; return answer; },
    });

    await expect(name(page)).toBeVisible();
    await expect(heading(page)).toBeFocused();
    await expect(tabs(page)).toBeVisible();
    await expect(back(page)).toBeVisible();
    expect(asked(calls)).toEqual([]);
});

// The least right and the shortest useful life are what somebody gets who chooses nothing.
for (const [moment, now, day, expiresAt] of [
    ['on an evening in November', MONDAY_EVENING, '2027-02-14', '2027-02-14T00:00:00+01:00'],
    ['just after midnight in the Netherlands', '2026-11-16T23:30:00Z', '2027-02-15', '2027-02-15T00:00:00+01:00'],
    ['in winter, for a day in summer', '2027-01-04T12:00:00Z', '2027-04-04', '2027-04-04T00:00:00+02:00'],
]) {
    test(`an integration made ${moment} only reads and works for 90 days unless the member chooses`, async ({ page }) => {
        const calls = await openForm(page, { now });
        await expect(readOnly(page)).toBeChecked();
        await expect(until(page)).toHaveValue(day);
        await name(page).fill(' Claude on laptop ');

        await create(page).click();

        await expect(secret(page)).toBeVisible();
        expect(created(calls)).toEqual([{ name: 'Claude on laptop', scopes: ['read'], expiresAt }]);
    });
}

test('an integration gets the right and the day the member chooses, once', async ({ page }) => {
    const calls = await openForm(page);
    await name(page).fill('Weekly script');
    await readAndChange(page).check();
    await until(page).fill('2027-07-01');

    await clickTwice(page, create(page));

    await expect(heading(page, 'Weekly script')).toBeFocused();
    await expect(page.getByText('Lezen en wijzigen · werkt tot 1 juli 2027')).toBeVisible();
    expect(created(calls)).toEqual([{ name: 'Weekly script', scopes: ['read', 'write'], expiresAt: '2027-07-01T00:00:00+02:00' }]);
});

test('the field for the day offers tomorrow up to 365 days ahead', async ({ page }) => {
    await openForm(page);

    await expect(until(page)).toHaveAttribute('min', '2026-11-17');
    await expect(until(page)).toHaveAttribute('max', '2027-11-16');
    await expect(until(page)).toHaveAccessibleDescription('Hooguit een jaar vooruit.');
});

test('a day after 365 days is refused at its field, and the form keeps what was filled in', async ({ page }) => {
    const calls = await openForm(page, { 'POST /me/tokens': refused('invalid_token_expiry', { title: 'Kies een datum binnen een jaar.' }) });
    await name(page).fill('Weekly script');
    await readAndChange(page).check();
    await until(page).fill('2027-11-17');

    await create(page).click();

    await expect(until(page)).toBeFocused();
    await expect(until(page)).toHaveAttribute('aria-invalid', 'true');
    await expect(until(page)).toHaveAccessibleDescription('Kies een datum binnen een jaar.');
    await expect(until(page)).toHaveValue('2027-11-17');
    await expect(name(page)).toHaveValue('Weekly script');
    await expect(readAndChange(page)).toBeChecked();
    expect(created(calls).map(({ expiresAt }) => expiresAt)).toEqual(['2027-11-17T00:00:00+01:00']);
});

test('a year of five digits is refused at its field, without a request', async ({ page }) => {
    const calls = await openForm(page);
    await name(page).fill('Weekly script');
    await until(page).fill('20277-01-01');

    await create(page).click();

    await expect(until(page)).toBeFocused();
    await expect(until(page)).toHaveAttribute('aria-invalid', 'true');
    await expect(until(page)).toHaveAccessibleDescription('Hooguit een jaar vooruit.');
    expect(created(calls)).toEqual([]);
});

for (const [state, field, value, reason] of [
    ['name', name, '   ', 'Vul een naam in.'],
    ['day', until, '', 'Kies een datum.'],
]) {
    test(`an integration without a ${state} is not sent, and the field says so`, async ({ page }) => {
        const calls = await openForm(page);
        await name(page).fill('Weekly script');
        await field(page).fill(value);

        await create(page).click();

        await expect(field(page)).toBeFocused();
        await expect(field(page)).toHaveAccessibleDescription(reason);
        await expect(page.locator('[aria-invalid]')).toHaveCount(1);
        expect(created(calls)).toEqual([]);
    });
}

test('a value the API refuses is told at its field', async ({ page }) => {
    await openForm(page, { 'POST /me/tokens': refused('invalid_input', { violations: [{ field: 'name', message: 'Deze naam is te lang.' }] }) });
    await name(page).fill('Weekly script');

    await create(page).click();

    await expect(name(page)).toBeFocused();
    await expect(name(page)).toHaveAccessibleDescription('Deze naam is te lang.');
});

test('a name that holds a secret code is told at its field', async ({ page }) => {
    const reason = 'In deze naam staat een geheime code. Kies een andere naam.';
    await openForm(page, { 'POST /me/tokens': refused('name_holds_secret', { title: reason }) });
    await name(page).fill('Weekly script');

    await create(page).click();

    await expect(name(page)).toBeFocused();
    await expect(name(page)).toHaveAccessibleDescription(reason);
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
    ['the admin switched integrations off', refused('api_tokens_disabled', {}, 409), 'De beheerder heeft koppelingen uitgezet. Ze werken nu niet, en je kunt geen nieuwe maken.'],
]) {
    test(`the form keeps what was filled in when ${state}`, async ({ page }) => {
        let next = answer;
        await openForm(page, { 'POST /me/tokens': () => next });
        await name(page).fill('Weekly script');
        await readAndChange(page).check();

        await create(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(name(page)).toHaveValue('Weekly script');
        await expect(readAndChange(page)).toBeChecked();
        next = CREATED;
        await create(page).click();
        await expect(heading(page, 'Weekly script')).toBeVisible();
        await expect(page.getByRole('alert')).toHaveCount(0);
    });
}

test('a form sent after the fifteen minutes asks for a code, and keeps what was filled in', async ({ page }) => {
    let answer = refused('reauthentication_required', {}, 403);
    const calls = await openForm(page, { 'POST /me/tokens': () => answer });
    await name(page).fill('Weekly script');
    await readAndChange(page).check();
    await until(page).fill('2027-07-01');

    await create(page).click();

    await expect(code(page)).toBeFocused();
    await expect(page.getByRole('alert')).toHaveText('Het is te lang geleden dat je inlogde. Vul eerst de code in die je per mail krijgt.');
    await expect(back(page, 'Annuleren')).toBeVisible();
    await expect(tabs(page)).toHaveCount(0);
    expect(asked(calls)).toHaveLength(1);
    answer = CREATED;
    await page.keyboard.type('48291375');
    await page.keyboard.press('Enter');
    await expect(name(page)).toHaveValue('Weekly script');
    await expect(readAndChange(page)).toBeChecked();
    await expect(until(page)).toHaveValue('2027-07-01');
    await expect(page.getByRole('alert')).toHaveCount(0);
    await create(page).click();
    await expect(heading(page, 'Weekly script')).toBeFocused();
});

test('the focus is on the page to confirm when the code for it could not be sent', async ({ page }) => {
    await openForm(page, { 'POST /me/tokens': refused('reauthentication_required', {}, 403), 'POST /auth/login-code': [500, {}] });
    await name(page).fill('Weekly script');

    await create(page).click();

    await expect(page.getByRole('alert')).toHaveText('Er ging iets mis. Probeer het opnieuw.');
    await expect(code(page)).toBeVisible();
    await expect(heading(page)).toBeFocused();
});

test('a session that ended while making an integration asks to log in', async ({ page }) => {
    await openForm(page, { 'POST /me/tokens': refused('unauthorized', {}, 401) });
    await name(page).fill('Weekly script');

    await create(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('a new integration shows its code, what it may do and until when, and tells about the mail', async ({ page }) => {
    await openCreated(page);

    await expect(heading(page, 'Claude on laptop')).toBeFocused();
    await expect(page).toHaveTitle('Claude on laptop - Neighbourhood Watch Example');
    await expect(page.getByText('Alleen lezen · werkt tot 14 februari 2027')).toBeVisible();
    await expect(page.getByText('De koppeling is gemaakt. Je krijgt hierover ook een mail.')).toBeVisible();
    await expect(page.getByText('Je ziet deze code maar één keer. Plak hem nu in je AI-app of programma. Kwijt? Trek de koppeling in en maak een nieuwe.')).toBeVisible();
    await expect(secret(page)).not.toBeEditable();
    await expect(back(page)).toBeVisible();
    await expect(tabs(page)).toBeVisible();
});

test('the focus moves to a new integration with the name of the page that made it', async ({ page }) => {
    await openForm(page);
    await name(page).fill('Nieuwe koppeling maken');

    await create(page).click();

    await expect(secret(page)).toBeVisible();
    await expect(heading(page)).toBeFocused();
});

/** The browser keeps the clipboard from a test, so the page gets one that a test can read or that refuses. */
async function replaceClipboard(page, { refuses = false } = {}) {
    await page.addInitScript((isRefused) => {
        window.copied = [];
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText: async (text) => { if (isRefused) { throw new Error('Refused.'); } window.copied.push(text); } },
        });
    }, refuses);
}

test('"Copy" copies the code and says so', async ({ page }) => {
    await replaceClipboard(page);
    await openCreated(page);

    await page.getByRole('button', { name: 'Kopiëren' }).click();

    await expect(page.getByRole('status')).toHaveText('De code is gekopieerd.');
    expect(await page.evaluate(() => window.copied)).toEqual([SECRET]);
});

test('a browser that refuses to copy leaves the code selected and says what to do', async ({ page }) => {
    await replaceClipboard(page, { refuses: true });
    await openCreated(page);

    await page.getByRole('button', { name: 'Kopiëren' }).click();

    await expect(page.getByRole('alert')).toHaveText('Kopiëren lukt niet. De code is nu geselecteerd. Kopieer die zelf.');
    await expect(secret(page)).toBeFocused();
    expect(await secret(page).evaluate((field) => field.value.slice(field.selectionStart, field.selectionEnd))).toBe(SECRET);
});

for (const [way, leave] of [
    ['a reload', (page) => page.reload()],
    ['the back button and the way forward', async (page) => {
        await page.goBack();
        await expect(heading(page, 'Koppelingen')).toBeVisible();
        await page.goForward();
    }],
    ['"Done" and the back button', async (page) => {
        await page.getByRole('link', { name: 'Klaar' }).click();
        await expect(heading(page, 'Koppelingen')).toBeVisible();
        await page.goBack();
    }],
    // A browser may keep the page itself in memory and show it as it was.
    ['another website and the back button', (page) => page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pagehide', { persisted: true })))],
]) {
    test(`the code of a new integration is gone after ${way}`, async ({ page }) => {
        await openCreated(page);

        await leave(page);

        await expect(name(page)).toHaveValue('');
        await expect(secret(page)).toHaveCount(0);
        await expect(page.getByText('Claude on laptop')).toHaveCount(0);
        expect(await page.locator('body').evaluate((body) => body.innerHTML)).not.toContain(SECRET);
    });
}

test('the browser keeps the code of a new integration nowhere', async ({ page }) => {
    await openCreated(page);

    const kept = await page.evaluate(() => JSON.stringify([{ ...localStorage }, { ...sessionStorage }, history.state, location.href, document.title]));

    expect(kept).not.toContain(SECRET);
    // Without this, a browser saves the value of a field with the open tabs.
    await expect(secret(page)).toHaveAttribute('autocomplete', 'off');
});

test('"Done" leads to the list with the new integration', async ({ page }) => {
    let tokens = [];
    await openCreated(page, { 'GET /me/tokens': () => ({ tokens }) });
    tokens = [integration(1, { name: 'Claude on laptop' })];

    await page.getByRole('link', { name: 'Klaar' }).click();

    await expect(heading(page, 'Koppelingen')).toBeFocused();
    await expect(page.getByRole('listitem').filter({ hasText: 'Claude on laptop' })).toBeVisible();
});

// The real API decides which moment is within 365 days, so the last day the field offers has to pass there.
test('a walker who stayed logged in makes and revokes integrations with the keyboard and the code from the mail', async ({ page, context }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/integrations');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(page.getByText('Je hebt geen koppelingen.')).toBeVisible();
    // A phone that closed the browser has only the cookie that remembers the device, which is no recent login.
    const cookies = await context.cookies();
    await context.clearCookies();
    await context.addCookies(cookies.filter((cookie) => cookie.expires > 0));

    await tabTo(page, open(page));
    await page.keyboard.press('Enter');
    await expect(code(page)).toBeVisible();
    await tabTo(page, code(page));
    await page.keyboard.type((await mailedCode(walker.email)).replace(' ', ''));
    await page.keyboard.press('Enter');
    await expect(name(page)).toBeVisible();
    await tabTo(page, name(page));
    await page.keyboard.type('Claude on laptop');
    await tabTo(page, readOnly(page));
    await page.keyboard.press('ArrowDown');
    await expect(readAndChange(page)).toBeChecked();
    await tabTo(page, until(page));
    await page.keyboard.press('Enter');
    await expect(secret(page)).toHaveValue(/^bpt_[0-9a-f]{64}$/);

    await tabTo(page, page.getByRole('link', { name: 'Klaar' }));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('listitem').filter({ hasText: 'Claude on laptop' })).toContainText(/Lezen en wijzigen · verloopt .+ · nog niet gebruikt/);

    await open(page).click();
    await name(page).fill('Weekly script');
    await until(page).fill(await until(page).getAttribute('max'));
    await create(page).click();
    await expect(heading(page, 'Weekly script')).toBeVisible();
    await page.getByRole('link', { name: 'Klaar' }).click();

    const revoke = page.getByRole('link', { name: 'Intrekken, Claude on laptop' });
    await tabTo(page, revoke);
    await page.keyboard.press('Enter');
    await expect(heading(page, 'Koppeling intrekken?')).toBeFocused();
    await tabTo(page, page.getByRole('button', { name: 'Intrekken' }));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('status')).toHaveText('De koppeling Claude on laptop is ingetrokken.');
    await page.reload();
    await expect(page.getByRole('listitem').filter({ hasText: 'Weekly script' })).toBeVisible();
    await expect(revoke).toHaveCount(0);
});
