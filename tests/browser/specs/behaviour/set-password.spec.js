import { createWalker, mailedCode, PASSWORD } from '../../support/backend.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, mockApi, test } from '../../support/test.js';

const FIFTEEN = 'lantern bicycle';
const CHALLENGE = '0123456789abcdef0123456789abcdef';
const refused = (code, more = {}, status = 422) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Je bent ingelogd.' });
const code = (page) => page.getByLabel('Code uit de e-mail');
const password = (page) => page.getByLabel('Nieuw wachtwoord');
const save = (page) => page.getByRole('button', { name: 'Wachtwoord opslaan' });
const start = (page) => page.getByRole('region', { name: 'Loopmaatje nodig' });
const codeHeading = (page) => page.getByRole('heading', { level: 1, name: 'Vul de code in' });
const logIn = (page) => page.getByRole('button', { name: 'Inloggen' });
const newCode = (page) => page.getByRole('button', { name: /Stuur een nieuwe code/ });
const notNow = (page) => page.getByRole('link', { name: 'Nu niet, ga naar de app' });
const bodies = (calls, key) => calls.filter((call) => call.key === key).map(({ body }) => body);
const asked = (calls) => bodies(calls, 'POST /auth/login-code');
const confirmed = (calls) => bodies(calls, 'POST /auth/confirm');
const saved = (calls) => bodies(calls, 'PUT /me/password');

/** Mary, just logged in with an invitation. */
async function openSetPassword(page, answers = {}) {
    let member = null;
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /me': () => member || refused('unauthorized', {}, 401),
        'POST /auth/invitation': () => { member = { ...MARY, recentlyAuthenticated: true }; return [204]; },
        'PUT /me/password': [204],
        ...answers,
    });
    await page.goto('/app/#/welcome/bpi_0123456789abcdef');
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(heading(page)).toBeVisible();

    return calls;
}

/** Mary, who logged in more than fifteen minutes ago and opens the page from an address. */
async function openTooLate(page, answers = {}) {
    const calls = await mockApi(page, {
        ...startAnswers(),
        'POST /auth/login-code': [202, { challengeId: CHALLENGE }],
        'POST /auth/confirm': [204],
        'PUT /me/password': [204],
        ...answers,
    });
    await page.goto('/app/#/welcome');

    return calls;
}

/** The field is emptied and gets the focus once the mail is on its way. */
async function askForNewCode(page) {
    await newCode(page).click();
    await expect(code(page)).toBeFocused();
}

test('a member who just logged in chooses a password at once, without a code', async ({ page }) => {
    const calls = await openSetPassword(page);

    await expect(password(page)).toBeVisible();
    await expect(code(page)).toHaveCount(0);
    expect(asked(calls)).toEqual([]);
});

test('a password goes with the address of the member, so a password manager keeps both', async ({ page }) => {
    await openSetPassword(page);

    const address = page.getByLabel('E-mailadres');
    await expect(address).toHaveValue('mary@example.org');
    await expect(address).toHaveAttribute('autocomplete', 'username');
    await expect(address).not.toBeEditable();
    await expect(password(page)).toHaveAttribute('autocomplete', 'new-password');
    await expect(password(page)).toHaveAccessibleDescription(
        'Minstens 15 tekens. Kies vier losse woorden die niet bij elkaar horen. Geen bekende zin, niet je naam en niet je e-mailadres.',
    );
    await expect(page.getByRole('navigation')).toHaveCount(0);
});

test('a saved password leads to Start, which says so, and the back button does not lead back', async ({ page }) => {
    const calls = await openSetPassword(page);
    await password(page).fill(FIFTEEN);

    await clickTwice(page, save(page));

    await expect(start(page)).toBeVisible();
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
    expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
    await page.goBack();
    await expect(heading(page)).toHaveCount(0);
});

test('"Not now, go to the app" saves nothing', async ({ page }) => {
    const calls = await openSetPassword(page);
    await password(page).fill(FIFTEEN);

    await notNow(page).click();

    await expect(start(page)).toBeVisible();
    expect(saved(calls)).toEqual([]);
});

// An emoji is one character for the API and two for JavaScript.
for (const [name, value] of [['nothing', ''], ['14 characters', 'lantern bicycl'], ['14 characters with an emoji', 'lantern bicyc🚲']]) {
    test(`${name} is too short, which the field says without a request`, async ({ page }) => {
        const calls = await openSetPassword(page);
        await password(page).fill(value);

        await save(page).click();

        await expect(password(page)).toBeFocused();
        await expect(password(page)).toHaveAttribute('aria-invalid', 'true');
        await expect(password(page)).toHaveAccessibleDescription(/^Kies een wachtwoord van minstens 15 tekens\. Minstens 15 tekens\./);
        expect(saved(calls)).toEqual([]);
    });
}

for (const [state, answer] of [
    ['too easy to guess', refused('password_too_weak', { title: 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.' })],
    ['refused for another reason', refused('invalid_input', { title: 'Een veld klopt niet.', violations: [{ field: 'password', message: 'Dit wachtwoord is te lang.' }] })],
]) {
    test(`a password that is ${state} stays in its field, with the reason`, async ({ page }) => {
        let next = answer;
        const calls = await openSetPassword(page, { 'PUT /me/password': () => next });
        await password(page).fill(FIFTEEN);

        await save(page).click();

        const reason = answer[1].violations ? 'Dit wachtwoord is te lang.' : answer[1].title;
        await expect(page.getByText(reason)).toBeVisible();
        await expect(password(page)).toHaveAccessibleDescription(new RegExp(`^${reason} Minstens 15 tekens`));
        await expect(password(page)).toBeFocused();
        await expect(password(page)).toHaveValue(FIFTEEN);
        next = [204];
        await password(page).press('Enter');
        await expect(start(page)).toBeVisible();
        expect(saved(calls)).toHaveLength(2);
    });
}

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the form keeps the password when ${state}`, async ({ page }) => {
        await openSetPassword(page, { 'PUT /me/password': answer });
        await password(page).fill(FIFTEEN);

        await save(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(password(page)).toHaveValue(FIFTEEN);
        await expect(password(page)).not.toHaveAttribute('aria-invalid', 'true');
    });
}

test('a password saved after the fifteen minutes asks for the code first, and is saved after it', async ({ page }) => {
    let next = refused('reauthentication_required', {}, 403);
    const calls = await openSetPassword(page, {
        'PUT /me/password': () => next,
        'POST /auth/login-code': [202, { challengeId: CHALLENGE }],
        'POST /auth/confirm': [204],
    });
    await password(page).fill(FIFTEEN);
    await save(page).click();
    await expect(codeHeading(page)).toBeFocused();
    await expect(page.getByRole('alert')).toHaveCount(0);
    next = [204];

    await code(page).fill('48291375');
    await logIn(page).click();
    await expect(heading(page)).toBeFocused();
    await password(page).fill(FIFTEEN);
    await save(page).click();

    await expect(start(page)).toBeVisible();
    expect(asked(calls)).toHaveLength(1);
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
    expect(saved(calls)).toHaveLength(2);
});

test('a page opened after the fifteen minutes asks for the code first, and then the password is saved', async ({ page }) => {
    const calls = await openTooLate(page);
    await expect(codeHeading(page)).toBeVisible();
    await expect(page.getByText('Tik op "Stuur een nieuwe code". Je krijgt dan een mail op mary@example.org')).toBeVisible();
    await expect(password(page)).toHaveCount(0);

    await clickTwice(page, newCode(page));
    await expect(code(page)).toBeFocused();
    await expect(page.getByText('Is dit adres bij ons bekend?')).toBeVisible();

    await code(page).fill('48291375');
    await logIn(page).click();

    await expect(heading(page)).toBeFocused();
    await expect(code(page)).toHaveCount(0);
    await expect(page.getByRole('alert')).toHaveCount(0);
    await password(page).fill(FIFTEEN);
    await save(page).click();
    await expect(start(page)).toBeVisible();
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
    expect(asked(calls)).toEqual([{ email: 'mary@example.org' }]);
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
    expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
});

// A link on another site opens these addresses, and an address gets three codes an hour.
test('a link to the page for the code sends no mail, also by way of the login page', async ({ page }) => {
    const calls = await openTooLate(page);
    await expect(codeHeading(page)).toBeVisible();
    await newCode(page).click();
    await expect(newCode(page)).toHaveText(/over \d:\d\d/);

    for (const address of ['/app/?again#/login', '/app/#/welcome']) {
        await page.goto(address);
        await expect(codeHeading(page)).toBeVisible();
        await expect(newCode(page)).toHaveText('Stuur een nieuwe code');
    }

    expect(asked(calls)).toHaveLength(1);
});

const keepRequest = (page, request) => page.addInitScript((kept) => localStorage.setItem('buurtpreventie.code-request', JSON.stringify(
    { challengeId: 'fedcba9876543210fedcba9876543210', email: 'mary@example.org', returnTo: '/welcome', requestedAt: Date.now(), ...kept },
)), request);

test('a code that is on its way is asked for without a second mail', async ({ page }) => {
    await keepRequest(page, {});
    const calls = await openTooLate(page);
    await expect(newCode(page)).toHaveText(/over \d:\d\d/);

    await code(page).fill('48291375');
    await logIn(page).click();

    await expect(heading(page)).toBeVisible();
    expect(asked(calls)).toEqual([]);
    expect(confirmed(calls)).toEqual([{ challengeId: 'fedcba9876543210fedcba9876543210', code: '48291375' }]);
});

test('a code of somebody else on this device is not the one asked for', async ({ page }) => {
    await keepRequest(page, { email: 'peter@example.org' });
    const calls = await openTooLate(page);
    await askForNewCode(page);

    await code(page).fill('48291375');
    await logIn(page).click();

    await expect(heading(page)).toBeVisible();
    expect(asked(calls)).toEqual([{ email: 'mary@example.org' }]);
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
});

for (const returnTo of ['https://example.org/', '//example.org/', 'javascript:alert(1)']) {
    test(`the code leads to a page of the app when the request on the device says ${returnTo}`, async ({ page }) => {
        await keepRequest(page, { returnTo });
        await openTooLate(page);
        const app = page.url().split('#')[0];

        await code(page).fill('48291375');
        await logIn(page).click();

        await expect(heading(page)).toBeVisible();
        expect(page.url()).toBe(`${app}#/welcome`);
    });
}

test('a wrong code keeps the member on the page for the code, with the tries left', async ({ page }) => {
    const calls = await openTooLate(page, { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 4 }, 401) });
    await askForNewCode(page);
    await code(page).fill('00000000');

    await logIn(page).click();

    await expect(page.getByRole('alert')).toContainText('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await expect(code(page)).toBeFocused();
    expect(saved(calls)).toEqual([]);
});

test('a code that cannot be sent is told, and a new try sends one', async ({ page }) => {
    let next = [500, {}];
    const calls = await openTooLate(page, { 'POST /auth/login-code': () => next });
    await newCode(page).click();
    await expect(page.getByRole('alert')).toHaveText('Er ging iets mis. Probeer het opnieuw.');
    await code(page).fill('48291375');
    await logIn(page).click();
    await expect(page.getByRole('alert')).toContainText('Deze code werkt niet meer.');
    expect(confirmed(calls)).toEqual([]);
    next = [202, { challengeId: CHALLENGE }];

    await newCode(page).click();
    await expect(code(page)).toBeFocused();
    await code(page).fill('48291375');
    await logIn(page).click();

    await expect(heading(page)).toBeVisible();
});

test('the page for the code offers a member the app instead of another way to log in', async ({ page }) => {
    await openTooLate(page);
    await expect(notNow(page)).toBeVisible();
    await expect(page.getByRole('link', { name: 'Ander e-mailadres' })).toHaveCount(0);

    await notNow(page).click();

    await expect(start(page)).toBeVisible();
});

test('a member who asked for too many codes reads when a new one can be sent, and can go on to the app', async ({ page }) => {
    await openTooLate(page, { 'POST /auth/login-code': [429, { type: 'urn:buurtpreventie:problem:too_many_requests' }, { 'Retry-After': '600' }] });
    await newCode(page).click();
    await expect(page.getByRole('alert')).toHaveText(/^Je hebt te vaak een code gevraagd\. Vanaf .+ kun je een nieuwe code vragen\.$/);
    await expect(notNow(page)).toBeFocused();
    await expect(page.getByRole('main')).not.toContainText('met je wachtwoord');
    await expect(page.getByRole('link', { name: 'Inloggen met wachtwoord' })).toHaveCount(0);

    await notNow(page).click();

    await expect(start(page)).toBeVisible();
});

test('a member whose code is used up can ask for a new one or go on to the app', async ({ page }) => {
    await openTooLate(page, { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 0 }, 401) });
    await askForNewCode(page);
    await code(page).fill('00000000');
    await logIn(page).click();
    await expect(newCode(page)).toBeFocused();
    await expect(page.getByRole('main')).not.toContainText('met je wachtwoord');
    await expect(page.getByRole('link', { name: 'Inloggen met wachtwoord' })).toHaveCount(0);

    await notNow(page).click();

    await expect(start(page)).toBeVisible();
});

test('a session that ended while a code is asked for asks to log in', async ({ page }) => {
    await openTooLate(page, { 'POST /auth/confirm': refused('unauthorized', {}, 401) });
    await askForNewCode(page);
    await code(page).fill('48291375');

    await logIn(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('a session that ended while choosing a password asks to log in', async ({ page }) => {
    await openSetPassword(page, { 'PUT /me/password': refused('unauthorized', {}, 401) });
    await password(page).fill(FIFTEEN);

    await save(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('the new password can be shown', async ({ page }) => {
    await openSetPassword(page);
    await password(page).fill(FIFTEEN);

    await page.getByRole('button', { name: 'Wachtwoord tonen' }).click();

    await expect(password(page)).toHaveAttribute('type', 'text');
    await expect(password(page)).toHaveValue(FIFTEEN);
});

test('a walker whose phone kept only "stay logged in" sets a password after the code from the mail', async ({ page, context }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await logIn(page).click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(walker.displayName);
    const cookies = await context.cookies();
    await context.clearCookies();
    await context.addCookies(cookies.filter((cookie) => cookie.expires > 0));
    await page.goto('about:blank');

    await page.goto('/app/#/welcome');
    await expect(codeHeading(page)).toBeVisible();
    await askForNewCode(page);
    await code(page).fill(await mailedCode(walker.email));
    await logIn(page).click();
    await expect(heading(page)).toBeFocused();
    await password(page).fill(PASSWORD);
    await save(page).click();

    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
});
