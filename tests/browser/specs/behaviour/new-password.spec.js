import { createWalker, mailedCode } from '../../support/backend.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { clickTwice, enterAndCountFocus, expect, hold, mockApi, tabTo, test } from '../../support/test.js';

const FIFTEEN = 'lantern bicycle';
const CHALLENGE = '0123456789abcdef0123456789abcdef';
const CODE_SENT = [202, { challengeId: CHALLENGE }];
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page, name = 'Wachtwoord instellen') => page.getByRole('heading', { level: 1, name, exact: true });
const open = (page) => page.getByRole('link', { name: 'Wachtwoord instellen' });
const code = (page) => page.getByLabel('Code uit de e-mail');
const password = (page) => page.getByLabel('Nieuw wachtwoord');
const save = (page) => page.getByRole('button', { name: 'Wachtwoord opslaan' });
const newCode = (page) => page.getByRole('button', { name: /Stuur een nieuwe code/ });
const bodies = (calls, key) => calls.filter((call) => call.key === key).map(({ body }) => body);
const asked = (calls) => bodies(calls, 'POST /auth/login-code');
const confirmed = (calls) => bodies(calls, 'POST /auth/confirm');
const saved = (calls) => bodies(calls, 'PUT /me/password');

async function openDetails(page, answers = {}) {
    const calls = await mockApi(page, {
        ...startAnswers(),
        'POST /auth/login-code': CODE_SENT,
        'POST /auth/confirm': [204],
        'PUT /me/password': [204],
        ...answers,
    });
    await page.goto('/app/#/account/details');
    await expect(heading(page, 'Mijn gegevens')).toBeVisible();

    return calls;
}

/** The page after a tap on My details, with the code on its way. */
async function openNewPassword(page, answers) {
    const calls = await openDetails(page, answers);
    await open(page).click();
    await expect(password(page)).toBeVisible();

    return calls;
}

async function fillIn(page, values = {}) {
    await code(page).fill(values.code || '48291375');
    await password(page).fill(values.password || FIFTEEN);
}

test('a tap sends one code and opens a page without tabs, which says where the code goes', async ({ page }) => {
    const calls = await openNewPassword(page);

    await expect(heading(page)).toBeFocused();
    await expect(page).toHaveTitle('Wachtwoord instellen - Neighbourhood Watch Example');
    await expect(page.getByText('Je krijgt een mail op mary@example.org met een code van 8 cijfers. Zo weten we zeker dat jij het bent.')).toBeVisible();
    await expect(page.getByRole('navigation')).toHaveCount(0);
    await expect(code(page)).toHaveAttribute('autocomplete', 'one-time-code');
    await expect(password(page)).toHaveAttribute('autocomplete', 'new-password');
    expect(asked(calls)).toEqual([{ email: 'mary@example.org' }]);
});

// A screen reader reads a field with its error once the field gets the focus, which it does not get while it has it.
test('a wrong code sent with Enter brings the focus to its field anew', async ({ page }) => {
    await openNewPassword(page, { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 4 }) });
    await password(page).fill(FIFTEEN);
    await code(page).fill('48291375');

    const timesFocused = await enterAndCountFocus(code(page));

    await expect(code(page)).toHaveAttribute('aria-invalid', 'true');
    await expect.poll(timesFocused).toBe(1);
    await expect(code(page)).toBeFocused();
});

test('a short password sent with Enter brings the focus to its field anew', async ({ page }) => {
    await openNewPassword(page);
    await code(page).fill('48291375');
    await password(page).fill('short');

    const timesFocused = await enterAndCountFocus(password(page));

    await expect(password(page)).toHaveAttribute('aria-invalid', 'true');
    await expect.poll(timesFocused).toBe(1);
    await expect(password(page)).toBeFocused();
});

test('"Cancel" returns to My details and changes nothing', async ({ page }) => {
    const calls = await openNewPassword(page);
    await fillIn(page);

    await page.getByRole('link', { name: 'Annuleren' }).click();

    await expect(heading(page, 'Mijn gegevens')).toBeFocused();
    expect([...confirmed(calls), ...saved(calls)]).toEqual([]);
});

test('a cancelled page that opens anew with the back button sends no second code', async ({ page }) => {
    const calls = await openNewPassword(page);
    await page.getByRole('link', { name: 'Annuleren' }).click();
    await expect(heading(page, 'Mijn gegevens')).toBeFocused();

    await page.goBack();

    await expect(password(page)).toBeVisible();
    expect(asked(calls)).toHaveLength(1);
});

test('a page cancelled before the app knows whether it needs a code sends none', async ({ page }) => {
    const calls = await openDetails(page);
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route('**/api/v1/me', async (route) => { await held; await route.fallback(); });
    await open(page).click();
    await expect(page.getByText('Even geduld.')).toBeVisible();

    await page.getByRole('link', { name: 'Annuleren' }).click();
    const answered = page.waitForResponse('**/api/v1/me');
    release();
    await answered;

    await expect(heading(page, 'Mijn gegevens')).toBeFocused();
    expect(asked(calls)).toEqual([]);
});

test('a page cancelled while saving sends no code when the fifteen minutes turn out to be over', async ({ page }) => {
    const calls = await openNewPassword(page, {
        'GET /me': { ...MARY, recentlyAuthenticated: true },
        'PUT /me/password': refused('reauthentication_required', {}, 403),
    });
    await password(page).fill(FIFTEEN);
    const release = await hold(page, '**/api/v1/me/password');
    await save(page).click();
    await page.getByRole('link', { name: 'Annuleren' }).click();
    await expect(heading(page, 'Mijn gegevens')).toBeFocused();

    const answered = page.waitForResponse('**/api/v1/me/password');
    release();
    await answered;
    await page.evaluate(() => new Promise((resolve) => { setTimeout(resolve, 100); }));

    expect(asked(calls)).toEqual([]);
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('a password refused after the page was cancelled is told on the page of that moment', async ({ page }) => {
    await openNewPassword(page, {
        'GET /me': { ...MARY, recentlyAuthenticated: true },
        'PUT /me/password': refused('password_too_weak', { title: 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.' }, 422),
    });
    await password(page).fill(FIFTEEN);
    const release = await hold(page, '**/api/v1/me/password');
    await save(page).click();
    await page.getByRole('link', { name: 'Annuleren' }).click();
    await expect(heading(page, 'Mijn gegevens')).toBeFocused();

    release();

    await expect(page.getByRole('alert')).toHaveText('Dit wachtwoord is te makkelijk te raden. Kies andere woorden.');
});

test('the right code and a good password lead to My details, which says so, and the back button does not lead back', async ({ page }) => {
    const calls = await openNewPassword(page);
    await fillIn(page, { code: '4829 1375' });

    await clickTwice(page, save(page));

    await expect(heading(page, 'Mijn gegevens')).toBeFocused();
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
    expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
    expect(await page.evaluate(() => localStorage.length)).toBe(0);
    await page.goBack();
    await expect(heading(page)).toHaveCount(0);
});

test('a wrong code is told at the code with the tries left, and saves no password', async ({ page }) => {
    let answer = refused('login_code_wrong', { attemptsLeft: 4 });
    const calls = await openNewPassword(page, { 'POST /auth/confirm': () => answer });
    await fillIn(page);

    await save(page).click();

    await expect(code(page)).toBeFocused();
    await expect(code(page)).toHaveAccessibleDescription('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await expect(password(page)).not.toHaveAttribute('aria-invalid', 'true');
    await expect(password(page)).toHaveValue(FIFTEEN);
    expect(saved(calls)).toEqual([]);
    answer = [204];
    await code(page).fill('48291376');
    await expect(code(page)).toHaveAccessibleDescription('De code plakken mag ook.');
    await save(page).click();
    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
});

test('an incomplete code is told at the code without a request', async ({ page }) => {
    const calls = await openNewPassword(page);
    await fillIn(page, { code: '4829' });

    await save(page).click();

    await expect(code(page)).toBeFocused();
    await expect(code(page)).toHaveAccessibleDescription('Vul alle 8 cijfers van de code in.');
    expect([...confirmed(calls), ...saved(calls)]).toEqual([]);
});

for (const [state, answer] of [
    ['wrong five times', refused('login_code_wrong', { attemptsLeft: 0 })],
    ['too old or used', refused('login_code_ended')],
]) {
    test(`after a code that is ${state} the member asks for a new one, and the password stays`, async ({ page }) => {
        let next = answer;
        const calls = await openNewPassword(page, { 'POST /auth/confirm': () => next });
        await fillIn(page);

        await save(page).click();

        await expect(code(page)).toHaveAccessibleDescription('Deze code werkt niet meer. Vraag een nieuwe code aan.');
        await expect(newCode(page)).toBeFocused();
        await expect(newCode(page)).toHaveText('Stuur een nieuwe code');
        await save(page).click();
        await expect(newCode(page)).toBeFocused();
        expect(confirmed(calls)).toHaveLength(1);

        next = [204];
        await newCode(page).click();
        await expect(code(page)).toBeFocused();
        await expect(code(page)).toHaveValue('');
        await expect(code(page)).toHaveAccessibleDescription('De code plakken mag ook.');
        await page.keyboard.type('48291375');
        await save(page).click();
        await expect(heading(page, 'Mijn gegevens')).toBeVisible();
        expect(asked(calls)).toHaveLength(2);
        expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
    });
}

for (const [state, first, answer, reason, sent] of [
    ['too easy to guess', FIFTEEN, refused('password_too_weak', { title: 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.' }, 422), 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.', 2],
    ['14 characters long', 'lantern bicycl', [204], 'Kies een wachtwoord van minstens 15 tekens.', 1],
]) {
    test(`a password that is ${state} is told at the password, and the next one needs no new code`, async ({ page }) => {
        let next = answer;
        const calls = await openNewPassword(page, { 'PUT /me/password': () => next });
        await fillIn(page, { password: first });

        await save(page).click();

        await expect(password(page)).toBeFocused();
        await expect(password(page)).toHaveAccessibleDescription(new RegExp(`^${reason} Minstens 15 tekens`));
        await expect(password(page)).toHaveValue(first);
        await expect(code(page)).toHaveCount(0);
        await expect(newCode(page)).toHaveCount(0);
        next = [204];
        await password(page).fill('lantern bicycle harbour');
        await password(page).press('Enter');
        await expect(heading(page, 'Mijn gegevens')).toBeVisible();
        expect([asked(calls).length, confirmed(calls).length, saved(calls).length]).toEqual([1, 1, sent]);
    });
}

test('a member who logged in or confirmed just now gets no mail and fills in only the password', async ({ page }) => {
    let me = MARY;
    const calls = await openDetails(page, { 'GET /me': () => me });
    me = { ...MARY, recentlyAuthenticated: true };

    await open(page).click();

    await expect(password(page)).toBeVisible();
    await expect(code(page)).toHaveCount(0);
    await expect(page.getByText(/Je krijgt een mail|Geen code gekregen/)).toHaveCount(0);
    await expect(newCode(page)).toHaveCount(0);
    await password(page).fill(FIFTEEN);
    await save(page).click();
    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
    expect([...asked(calls), ...confirmed(calls)]).toEqual([]);
    expect(saved(calls)).toEqual([{ password: FIFTEEN }]);
});

test('a password saved after the fifteen minutes asks for a code, and the password stays', async ({ page }) => {
    let answer = refused('reauthentication_required', {}, 403);
    const calls = await openNewPassword(page, { 'GET /me': { ...MARY, recentlyAuthenticated: true }, 'PUT /me/password': () => answer });
    await password(page).fill(FIFTEEN);

    await save(page).click();

    await expect(code(page)).toBeFocused();
    await expect(page.getByRole('alert')).toHaveText('Het is te lang geleden dat je inlogde. Vul eerst de code in die je per mail krijgt.');
    await expect(password(page)).toHaveValue(FIFTEEN);
    expect(asked(calls)).toEqual([{ email: 'mary@example.org' }]);
    answer = [204];
    await page.keyboard.type('48291375');
    await page.keyboard.press('Enter');
    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
    await expect(page.getByRole('alert')).toHaveCount(0);
    expect(saved(calls)).toHaveLength(2);
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    for (const [moment, key, confirmations] of [['checking the code', 'POST /auth/confirm', 2], ['saving the password', 'PUT /me/password', 1]]) {
        test(`the form keeps what was filled in when ${state} while ${moment}`, async ({ page }) => {
            let next = answer;
            const calls = await openNewPassword(page, { [key]: () => next });
            await fillIn(page);

            await save(page).click();

            await expect(page.getByRole('alert')).toHaveText(message);
            await expect(password(page)).toHaveValue(FIFTEEN);
            next = [204];
            await save(page).click();
            await expect(heading(page, 'Mijn gegevens')).toBeVisible();
            expect(confirmed(calls)).toHaveLength(confirmations);
        });
    }

    test(`the page opens without a code when ${state} while sending it, and sends it later`, async ({ page }) => {
        let next = answer;
        const calls = await openNewPassword(page, { 'POST /auth/login-code': () => next });
        await expect(page.getByRole('alert')).toHaveText(message);
        next = CODE_SENT;

        await newCode(page).click();

        await expect(code(page)).toBeFocused();
        await expect(page.getByRole('alert')).toHaveCount(0);
        await expect(newCode(page)).toBeDisabled();
        expect(asked(calls)).toHaveLength(2);
    });
}

test('a message about a failure goes with the next try', async ({ page }) => {
    let answer = [500, {}];
    await openNewPassword(page, { 'POST /auth/confirm': () => answer });
    await fillIn(page);
    await save(page).click();
    await expect(page.getByRole('alert')).toHaveText('Er ging iets mis. Probeer het opnieuw.');
    answer = refused('login_code_wrong', { attemptsLeft: 4 });

    await save(page).click();

    await expect(code(page)).toHaveAccessibleDescription('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('too many codes within an hour say from when a new one can be sent', async ({ page }) => {
    await page.clock.setFixedTime('2026-11-16T18:00:00Z');
    await openNewPassword(page, { 'POST /auth/login-code': [429, {}, { 'Retry-After': '2520' }] });

    await expect(page.getByRole('alert')).toHaveText('Je hebt te vaak een code gevraagd. Vanaf 19:42 kun je een nieuwe code vragen.');
    await expect(newCode(page)).toBeEnabled();
});

test('an earlier code still works after too many requests', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    let answer = CODE_SENT;
    const calls = await openNewPassword(page, { 'POST /auth/login-code': () => answer });
    await fillIn(page);
    await page.clock.runFor(61_000);
    answer = [429, {}, { 'Retry-After': '2520' }];
    await newCode(page).click();
    await expect(page.getByRole('alert')).toContainText('Vanaf 19:44');

    await save(page).click();

    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
});

test('too many wrong codes say how long to wait', async ({ page }) => {
    await page.clock.setFixedTime('2026-11-16T18:00:00Z');
    const calls = await openNewPassword(page, { 'POST /auth/confirm': [429, {}, { 'Retry-After': '1800' }] });
    await fillIn(page);

    await save(page).click();

    await expect(page.getByRole('alert')).toHaveText('Te vaak een verkeerde code. Wacht tot 19:30 en probeer het opnieuw.');
    expect(saved(calls)).toEqual([]);
});

test('a new code can be asked for after a minute', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    await page.clock.pauseAt('2026-11-16T18:00:01Z');
    await openNewPassword(page);
    await expect(newCode(page)).toBeDisabled();

    await page.clock.runFor(12_000);
    await expect(newCode(page)).toHaveText('Stuur een nieuwe code (over 0:48)');
    await page.clock.runFor(48_000);

    await expect(newCode(page)).toBeEnabled();
});

// A phone may close the app while its owner reads the mail.
test('a page that was closed takes the code from the mail and sends no second one', async ({ page }) => {
    const calls = await openNewPassword(page);

    await page.goto('about:blank');
    await page.goto('/app/#/account/details/password');
    await fillIn(page);
    await save(page).click();

    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
    expect(asked(calls)).toHaveLength(1);
    expect(confirmed(calls)).toEqual([{ challengeId: CHALLENGE, code: '48291375' }]);
});

test('a tap that opens the page in a new tab leaves no code to send in this one', async ({ page, context }) => {
    const calls = await openDetails(page);
    const opened = context.waitForEvent('page');
    await open(page).click({ modifiers: ['ControlOrMeta'] });
    await opened;

    await page.goto('/app/#/account/details/password');

    await expect(password(page)).toBeVisible();
    expect(asked(calls)).toEqual([]);
});

test('the address of the page alone sends no code', async ({ page }) => {
    const calls = await mockApi(page, { ...startAnswers(), 'POST /auth/login-code': CODE_SENT });
    await page.goto('/app/#/account/details/password');
    await expect(password(page)).toBeVisible();
    await expect(page.getByText('Tik op "Stuur een nieuwe code". Je krijgt dan een mail op mary@example.org met een code van 8 cijfers. '
        + 'Zo weten we zeker dat jij het bent.')).toBeVisible();
    await expect(page.getByRole('main').locator('strong')).toHaveText('mary@example.org');
    await expect(newCode(page)).toHaveText('Stuur een nieuwe code');
    expect(asked(calls)).toEqual([]);

    await newCode(page).click();

    await expect(newCode(page)).toHaveText(/^Stuur een nieuwe code \(over (1:00|0:5\d)\)$/);
    await expect(newCode(page)).toBeDisabled();
    await expect(page.getByText('Je krijgt een mail op mary@example.org met een code van 8 cijfers.')).toBeVisible();
    expect(asked(calls)).toHaveLength(1);
});

for (const [moment, key] of [['checking the code', 'POST /auth/confirm'], ['saving the password', 'PUT /me/password']]) {
    test(`a session that ended while ${moment} asks to log in`, async ({ page }) => {
        await openNewPassword(page, { [key]: refused('unauthorized') });
        await fillIn(page);

        await save(page).click();

        await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
    });
}

for (const [state, answer, title] of [
    ['a session that ended', refused('unauthorized'), 'Inloggen'],
    ['a failure of the app', [500, {}], 'Hier liep iets mis'],
]) {
    test(`${state} at the tap sends no code`, async ({ page }) => {
        let me = MARY;
        const calls = await openDetails(page, { 'GET /me': () => me });
        me = answer;

        await open(page).click();

        await expect(heading(page, title)).toBeVisible();
        expect(asked(calls)).toEqual([]);
    });
}

test('a walker who stayed logged in sets a password with the keyboard and the code from the mail', async ({ page, context }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/details');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(heading(page, 'Mijn gegevens')).toBeVisible();
    // A phone that closed the browser has only the cookie that remembers the device, which is no recent login.
    const cookies = await context.cookies();
    await context.clearCookies();
    await context.addCookies(cookies.filter((cookie) => cookie.expires > 0));

    await tabTo(page, open(page));
    await page.keyboard.press('Enter');
    await expect(code(page)).toBeVisible();
    await tabTo(page, code(page));
    await page.keyboard.type('00000000');
    await page.keyboard.press('Enter');
    await expect(code(page)).toHaveAccessibleDescription('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type((await mailedCode(walker.email)).replace(' ', ''));
    await tabTo(page, password(page));
    await page.keyboard.type('ditwachtwoordisgeheim');
    await page.keyboard.press('Enter');
    await expect(password(page)).toHaveAccessibleDescription(/^Dit wachtwoord is te makkelijk te raden\. Kies andere woorden\./);
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type('orchard kettle walrus pencil');
    await page.keyboard.press('Enter');
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');

    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill('orchard kettle walrus pencil');
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(walker.displayName);
});
