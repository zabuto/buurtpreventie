import { clickTwice, CONFIG, enterAndCountFocus, expect, mockApi, tabKey, tabTo, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const VISITOR = { 'GET /me': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] };
const CHALLENGE = { 'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }] };
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const email = (page) => page.getByLabel('E-mailadres');
const password = (page) => page.getByLabel('Wachtwoord', { exact: true });
const code = (page) => page.getByLabel('Code uit de e-mail');
const logIn = (page) => page.getByRole('button', { name: 'Inloggen' });

async function askForCode(page, answers = {}) {
    const calls = await mockApi(page, { ...VISITOR, ...CHALLENGE, ...answers });
    await page.goto('/app/');
    await email(page).fill('mary@example.org');
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();

    return calls;
}

test('the login page is what a visitor sees on any address, and a login leads to that address', async ({ page }) => {
    let member = VISITOR['GET /me'];
    await mockApi(page, { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login': () => { member = MARY; return [204]; } });

    await page.goto('/app/#/help');
    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');
    await password(page).press('Enter');

    await expect(page.getByRole('heading', { level: 1, name: 'Spoed en contact' })).toBeFocused();
});

for (const [returnTo, shown] of [['https://example.org/', 'Loopmaatje nodig'], ['//example.org/', 'Pagina niet gevonden'], ['javascript:alert(1)', 'Loopmaatje nodig']]) {
    test(`a code leads to a page of the app when the request on the device says ${returnTo}`, async ({ page }) => {
        let member = VISITOR['GET /me'];
        await page.addInitScript((path) => localStorage.setItem('buurtpreventie.code-request', JSON.stringify(
            { challengeId: '0123456789abcdef0123456789abcdef', email: 'mary@example.org', returnTo: path, requestedAt: Date.now() },
        )), returnTo);
        await mockApi(page, { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login-code/verify': () => { member = MARY; return [204]; } });
        await page.goto('/app/#/login/code');
        const app = page.url().split('#')[0];

        await code(page).fill('48291375');
        await logIn(page).click();

        await expect(page.getByRole('heading', { name: shown })).toBeVisible();
        expect(page.url().split('#')[0]).toBe(app);
    });
}

for (const [hash, name] of [['#https://example.org/', 'another site'], ['#/login', 'the login page itself'], ['#/no-such-page', 'a page the app does not know']]) {
    test(`a login on an address of ${name} leads to Start`, async ({ page }) => {
        let member = VISITOR['GET /me'];
        await mockApi(page, { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login': () => { member = MARY; return [204]; } });

        await page.goto(`/app/${hash}`);
        await email(page).fill('mary@example.org');
        await password(page).fill('lantern bicycle harbour');
        await logIn(page).click();

        await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
        expect(new URL(page.url()).pathname).toBe('/app/');
    });
}

test('the device keeps nothing of an address the app does not know', async ({ page }) => {
    await mockApi(page, {
        ...startAnswers(),
        ...VISITOR,
        'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
    });
    await page.goto('/app/#/welcome/bpi_0123456789abcdef/');
    await email(page).fill('mary@example.org');
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();

    const kept = await page.evaluate(() => JSON.stringify({ ...localStorage }));

    expect(kept).toContain('mary@example.org');
    expect(kept).not.toContain('bpi_0123456789abcdef');
});

// A window of a computer is as narrow as a phone when somebody zooms in, and a computer may be shared.
for (const [device, width, hasTouch, rememberMe] of [
    ['a phone', 320, true, true],
    ['a phone', 360, true, true],
    ['a phone', 390, true, true],
    ['a tablet', 768, true, false],
    ['a computer that is zoomed in', 683, false, false],
]) {
    test.describe(`on ${device} of ${width} pixels wide`, () => {
        test.use({ hasTouch, viewport: { width, height: 800 } });

        test(`the app asks to remember the device: ${rememberMe}`, async ({ page }) => {
            const calls = await mockApi(page, { ...VISITOR, 'POST /auth/login': refused('login_failed') });
            await page.goto('/app/');

            await email(page).fill('mary@example.org');
            await password(page).fill('lantern bicycle harbour');
            await logIn(page).click();
            await expect(page.getByRole('alert')).toBeVisible();

            await expect(page.getByRole('checkbox')).toHaveCount(0);
            expect(calls.find((call) => call.key === 'POST /auth/login').body).toEqual({
                email: 'mary@example.org',
                password: 'lantern bicycle harbour',
                rememberMe,
            });
        });
    });
}

test('empty fields are named at the field, without a request', async ({ page }) => {
    const calls = await mockApi(page, VISITOR);
    await page.goto('/app/');

    await logIn(page).click();

    await expect(email(page)).toBeFocused();
    await expect(email(page)).toHaveAccessibleDescription('Vul je e-mailadres in.');
    await expect(password(page)).toHaveAccessibleDescription('Vul je wachtwoord in.');
    expect(calls.map((call) => call.key)).not.toContain('POST /auth/login');
});

test('what the API finds wrong with a field shows at that field', async ({ page }) => {
    await mockApi(page, {
        ...VISITOR,
        'POST /auth/login': refused('invalid_input', { violations: [{ field: 'email', message: 'Dit is geen e-mailadres.' }] }, 422),
    });
    await page.goto('/app/');

    await email(page).fill('mary');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();

    await expect(email(page)).toHaveAccessibleDescription('Dit is geen e-mailadres.');
    await expect(password(page)).not.toHaveAttribute('aria-invalid', 'true');
});

test('an address that cannot exist is told at the field when a code is asked for', async ({ page }) => {
    await mockApi(page, { ...VISITOR, 'POST /auth/login-code': refused('invalid_email_address', {}, 422) });
    await page.goto('/app/');
    await email(page).fill('mary@example,org');

    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();

    await expect(email(page)).toHaveAccessibleDescription('Dit e-mailadres klopt niet. Kijk of er een typfout in staat.');
    await expect(email(page)).toBeFocused();
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('after too many wrong passwords only the code is left until the wait is over', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:20Z' });
    await mockApi(page, { ...VISITOR, 'POST /auth/login': [429, {}, { 'Retry-After': '3000' }] });
    await page.goto('/app/');
    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');

    await logIn(page).click();

    await expect(page.getByRole('alert')).toHaveText('Te vaak een verkeerd wachtwoord. Wacht tot 19:51, of log in met een code.');
    await expect(logIn(page)).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Stuur me een code per mail' })).toBeFocused();
    await page.clock.fastForward('50:01');
    await expect(logIn(page)).toBeVisible();
});

test('after too many wrong passwords and too many codes the page does not send anyone to the password', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:20Z' });
    await mockApi(page, {
        ...VISITOR,
        'POST /auth/login': [429, {}, { 'Retry-After': '3000' }],
        'POST /auth/login-code': [429, {}, { 'Retry-After': '2520' }],
    });
    await page.goto('/app/');
    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();
    await expect(logIn(page)).toHaveCount(0);

    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();

    await expect(page.getByRole('alert')).toHaveText('Je hebt te vaak een code gevraagd. Vanaf 19:43 kun je een nieuwe code vragen.');
});

for (const [state, wait, message] of [
    ['do not send anyone to a code that is refused', '00:00', 'Te vaak een verkeerd wachtwoord. Wacht tot 19:51 en probeer het opnieuw.'],
    ['offer a code once a new one is possible', '42:01', 'Te vaak een verkeerd wachtwoord. Wacht tot 20:33, of log in met een code.'],
]) {
    test(`after too many codes, too many wrong passwords ${state}`, async ({ page }) => {
        await page.clock.install({ time: '2026-11-16T18:00:20Z' });
        await mockApi(page, {
            ...VISITOR,
            'POST /auth/login': [429, {}, { 'Retry-After': '3000' }],
            'POST /auth/login-code': [429, {}, { 'Retry-After': '2520' }],
        });
        await page.goto('/app/');
        await email(page).fill('mary@example.org');
        await password(page).fill('lantern bicycle harbour');
        await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
        await expect(page.getByRole('alert')).toHaveText('Je hebt te vaak een code gevraagd. Wacht tot 19:43, of log in met je wachtwoord.');
        await page.clock.fastForward(wait);

        await logIn(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(page.getByRole('button', { name: 'Stuur me een code per mail' })).toBeFocused();
    });
}

test('after too many codes on the code page the login page does not send anyone to a code', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:20Z' });
    let answer = CHALLENGE['POST /auth/login-code'];
    await askForCode(page, {
        'POST /auth/login-code': () => answer,
        'POST /auth/login-code/verify': refused('login_code_ended'),
        'POST /auth/login': [429, {}, { 'Retry-After': '3000' }],
    });
    await code(page).fill('12345678');
    await logIn(page).click();
    answer = [429, {}, { 'Retry-After': '2520' }];
    await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();
    await page.getByRole('link', { name: 'Inloggen met wachtwoord' }).click();
    await password(page).fill('lantern bicycle harbour');

    await logIn(page).click();

    await expect(page.getByRole('alert')).toHaveText(/^Te vaak een verkeerd wachtwoord\. Wacht tot 19:5\d en probeer het opnieuw\.$/);
});

test('the login page sends nobody to a password that is refused, also on a later visit to it', async ({ page }) => {
    let answer = CHALLENGE['POST /auth/login-code'];
    await mockApi(page, {
        ...VISITOR,
        'POST /auth/login': [429, {}, { 'Retry-After': '3000' }],
        'POST /auth/login-code': () => answer,
    });
    await page.goto('/app/');
    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();
    await expect(page.getByRole('alert')).toBeVisible();
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await page.getByRole('link', { name: 'Ander e-mailadres' }).click();

    answer = [429, {}, { 'Retry-After': '2520' }];
    await email(page).fill('mary@example.org');
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();

    await expect(page.getByRole('alert')).toBeVisible();
    await expect(page.getByRole('alert')).not.toContainText('wachtwoord');
});

test('after too many wrong passwords the code page offers the password only once it works', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:20Z' });
    let answer = CHALLENGE['POST /auth/login-code'];
    await mockApi(page, {
        ...VISITOR,
        'POST /auth/login': [429, {}, { 'Retry-After': '900' }],
        'POST /auth/login-code': () => answer,
        'POST /auth/login-code/verify': refused('login_code_wrong', { attemptsLeft: 0 }),
    });
    const usePassword = page.getByRole('link', { name: 'Inloggen met wachtwoord' });
    const advice = page.getByText('Lukt dat niet meer? Log dan in met je wachtwoord.');
    await page.goto('/app/');
    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();
    await expect(logIn(page)).toHaveCount(0);
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await code(page).fill('12345678');
    await logIn(page).click();
    await expect(page.getByRole('alert')).toContainText('Deze code werkt daarom niet meer.');
    await expect(advice).toHaveCount(0);
    await expect(usePassword).toHaveCount(0);
    answer = [429, {}, { 'Retry-After': '2520' }];

    await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();

    await expect(page.getByRole('alert')).toHaveText(/^Je hebt te vaak een code gevraagd\. Vanaf 19:4\d kun je een nieuwe code vragen\.$/);
    await expect(usePassword).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Ander e-mailadres' })).toBeFocused();
    await page.clock.fastForward('15:01');
    await expect(usePassword).toBeVisible();
});

for (const [failure, answer, message] of [
    ['a failure of the app', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`${failure} leaves the login form as it was filled in`, async ({ page }) => {
        await mockApi(page, { ...VISITOR, 'POST /auth/login': answer });
        await page.goto('/app/');
        await email(page).fill('mary@example.org');
        await password(page).fill('lantern bicycle harbour');

        await logIn(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(email(page)).toHaveValue('mary@example.org');
        await expect(password(page)).toHaveValue('lantern bicycle harbour');
    });
}

for (const [name, request] of [['Inloggen', 'POST /auth/login'], ['Stuur me een code per mail', 'POST /auth/login-code']]) {
    test(`tapping "${name}" twice on a slow connection sends one request`, async ({ page }) => {
        const calls = await mockApi(page, { ...VISITOR, [request]: [500, {}] });
        await page.goto('/app/');
        await email(page).fill('mary@example.org');
        await password(page).fill('lantern bicycle harbour');

        await clickTwice(page, page.getByRole('button', { name }));

        await expect(page.getByRole('alert')).toBeVisible();
        expect(calls.filter(({ key }) => key.startsWith('POST')).map(({ key }) => key)).toEqual([request]);
    });
}

test('the password can be shown', async ({ page }) => {
    await mockApi(page, VISITOR);
    await page.goto('/app/');
    await password(page).fill('lantern bicycle harbour');

    await page.getByRole('button', { name: 'Wachtwoord tonen' }).click();

    await expect(password(page)).toHaveAttribute('type', 'text');
    await page.getByRole('button', { name: 'Wachtwoord verbergen' }).click();
    await expect(password(page)).toHaveAttribute('type', 'password');
});

test('the link to the privacy statement is there only when the association has one', async ({ page }) => {
    let privacyUrl = 'https://example.org/privacy';
    await mockApi(page, { ...VISITOR, 'GET /config': () => ({ ...CONFIG, privacyUrl }) });
    const link = page.getByRole('link', { name: 'Privacyverklaring (opent in een nieuw tabblad)' });

    await page.goto('/app/');
    await expect(link).toHaveAttribute('href', privacyUrl);
    await expect(link).toHaveAttribute('rel', 'noopener');

    privacyUrl = null;
    await page.reload();
    await expect(email(page)).toBeVisible();
    await expect(link).toHaveCount(0);
});

for (const [privacyUrl, links] of [['https://example.org/privacy', 1], [null, 0]]) {
    test(`the code page, also after a wrong code, has ${links} links to a privacy statement at ${privacyUrl}`, async ({ page }) => {
        await mockApi(page, {
            ...VISITOR,
            'GET /config': { ...CONFIG, privacyUrl },
            'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
            'POST /auth/login-code/verify': [401, { type: 'urn:buurtpreventie:problem:login_code_wrong', attemptsLeft: 4 }],
        });
        const link = page.getByRole('contentinfo').getByRole('link', { name: 'Privacyverklaring (opent in een nieuw tabblad)' });
        await page.goto('/app/');
        await email(page).fill('mary@example.org');
        await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
        await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();
        await expect(link).toHaveCount(links);

        await page.getByLabel('Code uit de e-mail').fill('12345678');
        await page.getByRole('button', { name: 'Inloggen' }).click();

        await expect(page.getByRole('alert')).toBeVisible();
        await expect(link).toHaveCount(links);
    });
}

for (const [name, hash] of [['the login page', ''], ['the page behind an invitation', '#/welcome/0123456789abcdef']]) {
    test(`${name} has no menu, no link to call 112 and two lines of help`, async ({ page }) => {
        await mockApi(page, VISITOR);

        await page.goto(`/app/${hash}`);

        await expect(page.getByRole('contentinfo')).toContainText('Lukt het niet? Vraag het je coördinator.');
        await expect(page.getByRole('contentinfo')).toContainText('Spoed of gevaar? Bel direct 112.');
        await expect(page.getByRole('navigation')).toHaveCount(0);
        await expect(page.locator('a[href^="tel:"], a[href="#/help"], a[href="#/handbook"]')).toHaveCount(0);
    });
}

test('"Forgotten your password?" sends a code, and asks for the address when it is missing', async ({ page }) => {
    const calls = await mockApi(page, { ...VISITOR, ...CHALLENGE });
    await page.goto('/app/');
    const forgotten = page.getByRole('button', { name: 'Wachtwoord vergeten?' });

    await forgotten.click();
    await expect(email(page)).toBeFocused();
    await expect(email(page)).toHaveAccessibleDescription('Vul je e-mailadres in.');
    await email(page).fill('mary@example.org');
    await forgotten.click();

    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeFocused();
    expect(calls.find((call) => call.key === 'POST /auth/login-code').body).toEqual({ email: 'mary@example.org' });
});

test('the code page speaks of the address with an "if", also after a wrong code', async ({ page }) => {
    const sentence = page.getByText('Is dit adres bij ons bekend? Dan krijg je een mail met een code van 8 cijfers.');
    await askForCode(page, { 'POST /auth/login-code/verify': refused('login_code_wrong', { attemptsLeft: 4 }) });
    await expect(sentence).toBeVisible();

    await code(page).fill('12345678');
    await logIn(page).click();

    await expect(page.getByRole('alert')).toHaveText(
        'Deze code klopt niet. Je kunt het nog 4 keer proberen. Een code werkt een uur; is je code ouder, vraag dan een nieuwe aan.',
    );
    await expect(sentence).toBeVisible();
    await expect(code(page)).toHaveAccessibleDescription(/klopt niet/);
});

test('a code counts without the spaces of the mail, and an incomplete one is not sent', async ({ page }) => {
    const calls = await askForCode(page, { 'POST /auth/login-code/verify': refused('login_code_wrong', { attemptsLeft: 4 }) });

    await code(page).fill('48');
    await logIn(page).click();
    await expect(page.getByRole('alert')).toHaveText('Vul alle 8 cijfers van de code in.');
    await code(page).fill('4829 1375');
    await expect(code(page)).toHaveValue('48291375');
    await logIn(page).click();
    await expect(page.getByRole('alert')).toContainText('klopt niet');

    expect(calls.filter((call) => call.key === 'POST /auth/login-code/verify').map((call) => call.body)).toEqual([
        { challengeId: '0123456789abcdef0123456789abcdef', code: '48291375', rememberMe: true },
    ]);
});

for (const [state, answer, message] of [
    ['an expired code', refused('login_code_ended'), 'Deze code werkt niet meer. Een code werkt een uur. Vraag een nieuwe code aan.'],
    ['the last wrong code', refused('login_code_wrong', { attemptsLeft: 0 }), 'Je hebt 5 keer een verkeerde code ingevuld. Deze code werkt daarom niet meer.'],
]) {
    test(`after ${state} the walker asks for a new one on the same page`, async ({ page }) => {
        const calls = await askForCode(page, { 'POST /auth/login-code/verify': answer });
        await code(page).fill('12345678');
        await logIn(page).click();
        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(logIn(page)).toHaveCount(0);

        await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();

        await expect(page.getByRole('alert')).toHaveCount(0);
        await expect(code(page)).toHaveValue('');
        await expect(logIn(page)).toBeVisible();
        expect(calls.filter((call) => call.key === 'POST /auth/login-code')).toHaveLength(2);
    });
}

test('a new code can be asked for after a minute', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    await page.clock.pauseAt('2026-11-16T18:00:01Z');
    await askForCode(page);
    const again = page.getByRole('button', { name: /Stuur een nieuwe code/ });
    await expect(again).toBeDisabled();
    await expect(again).toHaveText('Stuur een nieuwe code (over 1:00)');

    await page.clock.runFor(12_000);
    await expect(again).toHaveText('Stuur een nieuwe code (over 0:48)');
    await page.clock.runFor(48_000);

    await expect(again).toBeEnabled();
    await expect(again).toHaveText('Stuur een nieuwe code');
});

test('who asked for too many codes reads until when to wait', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    let answer = CHALLENGE['POST /auth/login-code'];
    await askForCode(page, { 'POST /auth/login-code': () => answer, 'POST /auth/login-code/verify': refused('login_code_ended') });
    await code(page).fill('12345678');
    await logIn(page).click();
    answer = [429, {}, { 'Retry-After': '2520' }];

    await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();

    await expect(page.getByRole('alert')).toContainText(/Wacht tot 19:4\d, of log in met je wachtwoord\./);
    await page.getByRole('link', { name: 'Inloggen met wachtwoord' }).click();
    await expect(email(page)).toHaveValue('mary@example.org');
});

test('a code still works after a refused request for a new one', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    let answer = CHALLENGE['POST /auth/login-code'];
    const calls = await askForCode(page, { 'POST /auth/login-code': () => answer, 'POST /auth/login-code/verify': [204] });
    const again = page.getByRole('button', { name: 'Stuur een nieuwe code' });
    await page.clock.runFor(61_000);
    answer = [429, {}, { 'Retry-After': '2520' }];
    await again.click();
    await expect(page.getByRole('alert')).toHaveText(/^Je hebt te vaak een code gevraagd\. Vanaf 19:4\d kun je een nieuwe code vragen\.$/);
    await expect(again).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Inloggen met wachtwoord' })).toBeVisible();
    await expect(code(page)).toBeFocused();

    await code(page).fill('12345678');
    await logIn(page).click();

    await expect.poll(() => calls.filter((call) => call.key === 'POST /auth/login-code/verify').map((call) => call.body.code)).toEqual(['12345678']);
});

test('a new code can be asked for once the wait is over', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    let answer = CHALLENGE['POST /auth/login-code'];
    await askForCode(page, { 'POST /auth/login-code': () => answer });
    const again = page.getByRole('button', { name: 'Stuur een nieuwe code' });
    await page.clock.runFor(61_000);
    answer = [429, {}, { 'Retry-After': '2520' }];
    await again.click();
    await expect(again).toHaveCount(0);

    await page.clock.runFor(2_521_000);

    await expect(again).toBeEnabled();
    await expect(code(page)).toBeEditable();
});

test('"Other email address" is an underlined link', async ({ page }) => {
    await askForCode(page);

    await expect(page.getByRole('link', { name: 'Ander e-mailadres' })).toHaveCSS('text-decoration-line', 'underline');
});

test('"Other email address" forgets the code that was asked for', async ({ page }) => {
    await askForCode(page);

    await page.getByRole('link', { name: 'Ander e-mailadres' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeFocused();
    await page.goto('about:blank');
    await page.goto('/app/');
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    expect(await page.evaluate(() => localStorage.length)).toBe(0);
});

for (const way of ['the code', 'the password']) {
    test(`a login with ${way} opens the page asked for and forgets the request for a code`, async ({ page }) => {
        let member = VISITOR['GET /me'];
        const accept = () => { member = MARY; return [204]; };
        await mockApi(page, { ...startAnswers(), ...CHALLENGE, 'GET /me': () => member, 'POST /auth/login': accept, 'POST /auth/login-code/verify': accept });
        await page.goto('/app/#/help');
        await email(page).fill('mary@example.org');
        await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
        await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();

        if (way === 'the code') {
            await code(page).fill('48291375');
        } else {
            await page.goto('/app/#/login');
            await password(page).fill('lantern bicycle harbour');
        }
        await logIn(page).click();

        await expect(page.getByRole('heading', { level: 1, name: 'Spoed en contact' })).toBeVisible();
        expect(await page.evaluate(() => localStorage.length)).toBe(0);
    });
}

// The member is known a moment before the page is: in between, the app would show a member the page of the login.
test('a login with a code shows no other page on the way', async ({ page }) => {
    let member = VISITOR['GET /me'];
    await askForCode(page, { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login-code/verify': () => { member = MARY; return [204]; } });
    await page.evaluate(() => {
        window.titles = [];
        new MutationObserver(() => window.titles.push(document.title)).observe(document.head, { childList: true, subtree: true, characterData: true });
    });

    await code(page).fill('48291375');
    await logIn(page).click();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    expect(await page.evaluate(() => window.titles)).toEqual(['Start - Neighbourhood Watch Example']);
});

test('the app forgets the address of a code after an hour', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:00:00Z' });
    await askForCode(page);

    await page.clock.setSystemTime('2026-11-16T19:01:00Z');
    await page.reload();

    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    expect(await page.evaluate(() => localStorage.length)).toBe(0);
});

test('the app forgets the address of a code after an hour for a member who is logged in too', async ({ page }) => {
    await page.addInitScript(() => localStorage.setItem('buurtpreventie.code-request', JSON.stringify(
        { challengeId: '0123456789abcdef0123456789abcdef', email: 'mary@example.org', returnTo: '/', requestedAt: Date.now() - 3_601_000 },
    )));
    await mockApi(page, startAnswers());

    await page.goto('/app/');

    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    expect(await page.evaluate(() => localStorage.getItem('buurtpreventie.code-request'))).toBeNull();
});

// A screen reader reads a field with its error once the field gets the focus, which it does not get while it has it.
test('an empty address sent with Enter brings the focus to its field anew', async ({ page }) => {
    await mockApi(page, VISITOR);
    await page.goto('/app/');
    await password(page).fill('lantern bicycle harbour');
    await email(page).focus();

    const timesFocused = await enterAndCountFocus(email(page));

    await expect(email(page)).toHaveAttribute('aria-invalid', 'true');
    await expect.poll(timesFocused).toBe(1);
    await expect(email(page)).toBeFocused();
});

test('another tab shows the member who logged in last', async ({ page, context }) => {
    const other = await context.newPage();
    const jan = { ...MARY, id: '019a8b3c-0000-7000-8000-0000000000aa', name: 'Jan de Boer', displayName: 'Jan B.', email: 'jan@example.org' };
    let member = MARY;
    const answers = { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login': () => { member = jan; return [204]; } };
    await mockApi(page, answers);
    await mockApi(other, answers);
    await other.goto('/app/#/account/details');
    await expect(other.getByRole('definition').first()).toHaveText('Mary Vermeer');
    member = VISITOR['GET /me'];
    await page.goto('/app/');

    await email(page).fill('jan@example.org');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();

    await expect(other.getByRole('definition').first()).toHaveText('Jan de Boer');
    const kept = await page.evaluate(() => JSON.stringify(localStorage));
    expect(kept).not.toContain(jan.id);
});

for (const [request, what] of [['GET /me', 'the member'], ['GET /config', 'the settings']]) {
    test(`another tab shows the member who logged in last when ${what} cannot be loaded after the login`, async ({ page, context }) => {
        const other = await context.newPage();
        const jan = { ...MARY, id: '019a8b3c-0000-7000-8000-0000000000aa', name: 'Jan de Boer', displayName: 'Jan B.', email: 'jan@example.org' };
        let member = MARY;
        const answers = { ...startAnswers(), 'GET /me': () => member };
        await mockApi(other, answers);
        await other.goto('/app/#/account/details');
        await expect(other.getByRole('definition').first()).toHaveText('Mary Vermeer');
        member = VISITOR['GET /me'];
        const before = { ...VISITOR, 'GET /config': { ...CONFIG, loggedIn: false } }[request];
        await mockApi(page, {
            ...answers,
            [request]: () => (member === jan ? [500, {}] : before),
            'POST /auth/login': () => { member = jan; return [204]; },
        });
        await page.goto('/app/');

        await email(page).fill('jan@example.org');
        await password(page).fill('lantern bicycle harbour');
        await logIn(page).click();

        await expect(other.getByRole('definition').first()).toHaveText('Jan de Boer');
    });
}

test('another tab keeps its page when the same member logs in', async ({ page, context }) => {
    const other = await context.newPage();
    let member = MARY;
    const answers = { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login': () => { member = MARY; return [204]; } };
    await mockApi(page, answers);
    await mockApi(other, answers);
    await other.goto('/app/#/account/details');
    await other.getByLabel('Telefoonnummer').fill('099 123 45 67');
    member = VISITOR['GET /me'];
    await page.goto('/app/');

    await email(page).fill('mary@example.org');
    await password(page).fill('lantern bicycle harbour');
    await logIn(page).click();

    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(other.getByLabel('Telefoonnummer')).toHaveValue('099 123 45 67');
});

test('a visitor who opens the code page without a request can still ask for a code', async ({ page }) => {
    await mockApi(page, { ...VISITOR, ...CHALLENGE });
    await page.goto('/app/#/login/code');

    await email(page).fill('mary@example.org');
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();
});

test('too many tries with a code say how long to wait', async ({ page }) => {
    await page.clock.setFixedTime('2026-11-16T18:00:00Z');
    await askForCode(page, { 'POST /auth/login-code/verify': [429, {}, { 'Retry-After': '1800' }] });

    await code(page).fill('12345678');
    await logIn(page).click();

    await expect(page.getByRole('alert')).toHaveText('Te vaak een verkeerde code. Wacht tot 19:30 en probeer het opnieuw.');
});

test('a code that meets no connection stays filled in, and works on a second try', async ({ page }) => {
    let member = VISITOR['GET /me'];
    let answer = 'no connection';
    await askForCode(page, { ...startAnswers(), 'GET /me': () => member, 'POST /auth/login-code/verify': () => answer });
    await code(page).fill('48291375');

    await logIn(page).click();

    await expect(page.getByRole('alert')).toHaveText('Geen internet. Probeer het opnieuw als je weer internet hebt.');
    await expect(code(page)).toHaveValue('48291375');
    [member, answer] = [MARY, [204]];
    await logIn(page).click();
    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('tapping "Log in" twice sends a code once', async ({ page }) => {
    let member = VISITOR['GET /me'];
    const calls = await askForCode(page, {
        ...startAnswers(),
        'GET /me': () => member,
        'POST /auth/login-code/verify': () => { member = MARY; return [204]; },
    });
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route('**/api/v1/me', async (route) => { await held; await route.fallback(); });
    await code(page).fill('48291375');

    const verified = page.waitForRequest('**/api/v1/me');
    await logIn(page).click();
    await verified;
    await logIn(page).click();
    release();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    expect(calls.filter((call) => call.key === 'POST /auth/login-code/verify')).toHaveLength(1);
});

test('the focus moves to what is left to do when the button that had it goes', async ({ page }) => {
    let answer = CHALLENGE['POST /auth/login-code'];
    await askForCode(page, { 'POST /auth/login-code': () => answer, 'POST /auth/login-code/verify': refused('login_code_ended') });
    await code(page).fill('12345678');

    await logIn(page).click();
    const again = page.getByRole('button', { name: 'Stuur een nieuwe code' });
    await expect(again).toBeFocused();
    answer = [429, {}, { 'Retry-After': '2520' }];
    await again.click();

    await expect(page.getByRole('link', { name: 'Inloggen met wachtwoord' })).toBeFocused();
});

test('a visitor logs in with the keyboard alone, with a password and with a code', async ({ page }) => {
    const calls = await mockApi(page, {
        ...VISITOR, ...CHALLENGE, 'POST /auth/login': refused('login_failed'), 'POST /auth/login-code/verify': refused('login_code_wrong', { attemptsLeft: 4 }),
    });
    await page.goto('/app/');
    await expect(email(page)).toBeVisible();

    await page.keyboard.press(tabKey(page));
    await page.keyboard.type('mary@example.org');
    await page.keyboard.press(tabKey(page));
    await page.keyboard.type('lantern bicycle harbour');
    await page.keyboard.press('Enter');
    await expect(password(page)).toBeFocused();
    await expect(page.getByRole('alert')).toBeVisible();
    await tabTo(page, page.getByRole('button', { name: 'Stuur me een code per mail' }));
    await page.keyboard.press('Space');
    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeFocused();
    await tabTo(page, code(page));
    await page.keyboard.type('48291375');
    await page.keyboard.press('Enter');
    await expect(page.getByRole('alert')).toContainText('klopt niet');

    expect(calls.map((call) => call.key).filter((key) => key.startsWith('POST'))).toEqual([
        'POST /auth/login', 'POST /auth/login-code', 'POST /auth/login-code/verify',
    ]);
});

test('a walker who comes back with a half-filled form finds it as it was', async ({ page }) => {
    await page.clock.install();
    await mockApi(page, VISITOR);
    await page.goto('/app/');
    await email(page).fill('mary@exam');

    await page.clock.fastForward('10:00');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(email(page)).toHaveValue('mary@exam');
});
