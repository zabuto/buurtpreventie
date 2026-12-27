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
const saved = (calls) => calls.filter(({ key }) => key === 'PUT /me/password').map(({ body }) => body);

/** Mary, just logged in with her invitation. */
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

test('"Nu niet, ga naar de app" saves nothing', async ({ page }) => {
    const calls = await openSetPassword(page);
    await password(page).fill(FIFTEEN);

    await page.getByRole('link', { name: 'Nu niet, ga naar de app' }).click();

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

test('a password saved after the fifteen minutes asks for a code on the same page, and the password stays', async ({ page }) => {
    let next = refused('reauthentication_required', {}, 403);
    const calls = await openSetPassword(page, {
        'PUT /me/password': () => next,
        'POST /auth/login-code': [202, { challengeId: CHALLENGE }],
        'POST /auth/confirm': [204],
    });
    await password(page).fill(FIFTEEN);
    await save(page).click();
    await expect(page.getByRole('alert')).toHaveText('Het is te lang geleden dat je inlogde. Vul eerst de code in die je per mail krijgt.');
    await expect(code(page)).toBeFocused();
    await expect(password(page)).toHaveValue(FIFTEEN);
    next = [204];

    await code(page).fill('482913');
    await save(page).click();

    await expect(start(page)).toBeVisible();
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
    expect(calls.filter(({ key }) => key === 'POST /auth/login-code')).toHaveLength(1);
    expect(calls.filter(({ key }) => key === 'POST /auth/confirm').map(({ body }) => body)).toEqual([{ challengeId: CHALLENGE, code: '482913' }]);
    expect(saved(calls)).toHaveLength(2);
});

test('a page opened after the fifteen minutes tells how to get a code, and sends none by itself', async ({ page }) => {
    const calls = await mockApi(page, {
        ...startAnswers(),
        'PUT /me/password': [204],
        'POST /auth/login-code': [202, { challengeId: CHALLENGE }],
        'POST /auth/confirm': [204],
    });
    await page.goto('/app/#/welcome');
    await expect(page.getByText('Tik op "Stuur een nieuwe code".')).toBeVisible();
    expect(calls.filter(({ key }) => key === 'POST /auth/login-code')).toEqual([]);

    await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();
    // The answer empties the field before it gets the focus, so a code filled in earlier would be lost.
    await expect(code(page)).toBeFocused();
    await code(page).fill('482913');
    await password(page).fill(FIFTEEN);
    await save(page).click();

    await expect(start(page)).toBeVisible();
    expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
});

test('a code that cannot be sent is told on the page, and "Nu niet" leads to the app', async ({ page }) => {
    await openSetPassword(page, {
        'PUT /me/password': refused('reauthentication_required', {}, 403),
        'POST /auth/login-code': [500, {}],
    });
    await password(page).fill(FIFTEEN);

    await save(page).click();

    await expect(page.getByRole('alert')).toHaveText('Er ging iets mis. Probeer het opnieuw.');
    await expect(page.getByText('Tik op "Stuur een nieuwe code".')).toBeVisible();
    await page.getByRole('link', { name: 'Nu niet, ga naar de app' }).click();
    await expect(start(page)).toBeVisible();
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
