import { createWalker, mailedCode, PASSWORD } from '../../support/backend.js';
import { expect, test } from '../../support/test.js';

const inDays = (days) => new Date(Math.floor(Date.now() / 3_600_000) * 3_600_000 + days * 86_400_000);

async function logIn(page, walker) {
    await page.goto('/app/');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(walker.displayName);
}

test('a walker logs in with a password and stays logged in on a phone', async ({ page, context }) => {
    const walker = await createWalker('Mary');

    await logIn(page, walker);

    const cookies = (await context.cookies()).map((cookie) => ({ persists: cookie.expires > 0, httpOnly: cookie.httpOnly }));
    expect(cookies).toContainEqual({ persists: true, httpOnly: true });
    await page.reload();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(walker.displayName);
});

test('the console stays empty for a visitor who opens the app', async ({ page }) => {
    const messages = [];
    page.on('console', (message) => messages.push(message.text()));

    await page.goto('/app/');

    await expect(page.getByLabel('E-mailadres')).toBeVisible();
    expect(messages).toEqual([]);
});

test('a wrong password gives one message, keeps the address and empties the password', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/');

    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill('not the password at all');
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(page.getByRole('alert')).toHaveText('E-mailadres of wachtwoord klopt niet. Probeer het opnieuw.');
    for (const field of [page.getByLabel('E-mailadres'), page.getByLabel('Wachtwoord', { exact: true })]) {
        await expect(field).toHaveAttribute('aria-invalid', 'true');
        await expect(field).toHaveAccessibleDescription(/klopt niet/);
    }
    await expect(page.getByLabel('E-mailadres')).toHaveValue(walker.email);
    await expect(page.getByLabel('Wachtwoord', { exact: true })).toHaveValue('');
});

test('a walker logs in with the code from the mail, also after closing the page', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();
    const code = await mailedCode(walker.email);

    // Opened from the home screen, the app starts at its first page.
    await page.goto('about:blank');
    await page.goto('/app/');
    await expect(page.getByText(walker.email)).toBeVisible();
    await page.getByLabel('Code uit de e-mail').fill('00000000');
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(page.getByRole('alert')).toContainText('Deze code klopt niet. Je kunt het nog 4 keer proberen.');
    await page.getByLabel('Code uit de e-mail').fill(code);
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(page.getByRole('heading', { level: 1 })).toContainText(walker.displayName);
});

test('the code page looks the same for an address without a member', async ({ page }) => {
    const walker = await createWalker('Mary');
    const pages = [];
    for (const address of [walker.email, walker.email.replace('mary', 'nobody')]) {
        await page.goto('about:blank');
        await page.goto('/app/#/login');
        await page.getByLabel('E-mailadres').fill(address);
        await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
        await page.getByLabel('Code uit de e-mail').fill('00000000');
        await page.getByRole('button', { name: 'Inloggen' }).click();
        await expect(page.getByRole('alert')).toBeVisible();

        pages.push((await page.locator('main').innerText()).replace(address, '').replace(/over \d:\d\d/, ''));
    }

    expect(pages[1]).toBe(pages[0]);
    expect(pages[0]).toContain('Je kunt het nog 4 keer proberen.');
});

test('an app whose session has ended asks to log in and returns to the page', async ({ page }) => {
    const walker = await createWalker('Mary');
    await logIn(page, walker);
    await page.getByRole('link', { name: 'Kalender' }).click();
    const status = await page.evaluate(async () => {
        const answer = await fetch('../api/v1/auth/logout', { method: 'POST', headers: { 'csrf-token': 'a-token-of-at-least-24-characters' } });

        return answer.status;
    });
    expect(status).toBe(204);

    await page.reload();
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(PASSWORD);
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Kalender' })).toBeVisible();
});

test('the first login keeps the language of the phone, and the account shows the version, also in an app opened anew', async ({ page, context }) => {
    const walker = await createWalker('Mary');
    await logIn(page, walker);
    await expect.poll(() => page.evaluate(async () => (await (await fetch('../api/v1/me')).json()).language)).toBe('nl');

    await page.getByRole('link', { name: /Mijn account/ }).click();

    const version = page.getByText(/^Versie (v\d|onbekend)/);
    await expect(version).toBeVisible();
    // A phone that closed the browser has only the cookie that remembers the device.
    const cookies = await context.cookies();
    await context.clearCookies();
    await context.addCookies(cookies.filter((cookie) => cookie.expires > 0));
    await page.reload();
    await expect(version).toBeVisible();
});

test('a walker who logs out on the account page stays logged out after a reload', async ({ page }) => {
    const walker = await createWalker('Mary');
    await logIn(page, walker);
    await page.getByRole('link', { name: /Mijn account/ }).click();

    await page.getByRole('button', { name: 'Uitloggen' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    await page.reload();
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
    await logIn(page, walker);
});

test('an answer that comes after the logout does not log the walker in', async ({ page, context, playwright }) => {
    const walker = await createWalker('Mary');
    let answerNow;
    const loggedOut = new Promise((resolve) => { answerNow = resolve; });
    let cookiesOfAnswer;
    const answered = new Promise((resolve) => { cookiesOfAnswer = resolve; });
    // The API answers a request that waited with the cookies it was sent with, so it starts a session from "stay logged in".
    await page.route('**/me/rounds?view=to_report*', async (route) => {
        const cookie = (await context.cookies()).map(({ name, value }) => `${name}=${value}`).join('; ');
        await loggedOut;
        const api = await playwright.request.newContext({ ignoreHTTPSErrors: true });
        const response = await api.get(route.request().url(), { headers: { cookie } });
        await route.fulfill({ response }).catch(() => {});
        cookiesOfAnswer(response.headers()['set-cookie'] ?? '');
    }, { times: 1 });
    await page.goto('/app/');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await page.getByRole('link', { name: /Mijn account/ }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();

    answerNow();
    expect(await answered).toContain('__Host-buurtpreventie_session=');

    await page.reload();
    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
});

for (const [browser, headers] of [['this browser', {}], ['Safari on iOS 15', { 'X-Test-Browser': 'ios-15' }]]) {
    test(`a walker signs up for a round and takes it back in ${browser}`, async ({ page, context, extraHTTPHeaders }) => {
        await context.setExtraHTTPHeaders({ ...extraHTTPHeaders, ...headers });
        const [walker, buddy] = [await createWalker('Mary'), await createWalker('Peter')];
        await buddy.planRound(inDays(2));
        await logIn(page, walker);
        const card = page.getByRole('article').filter({ hasText: buddy.displayName });

        await card.getByRole('button', { name: /Ik loop mee/ }).click();

        const next = page.getByRole('region', { name: 'Je volgende ronde' });
        await expect(next).toContainText(`jij en ${buddy.displayName}`);
        await expect(card).toHaveCount(0);
        await expect(page.getByRole('status')).toContainText('Je loopt mee op');
        await page.getByRole('button', { name: 'Ongedaan maken' }).click();
        await expect(card).toBeVisible();
        await expect(next).toHaveCount(0);
    });
}

test('Start shows what changed elsewhere when a walker returns after a minute', async ({ page }) => {
    const [walker, buddy] = [await createWalker('Mary'), await createWalker('Peter')];
    const roundId = await buddy.planRound(inDays(3));
    await page.clock.install();
    await logIn(page, walker);
    await expect(page.getByRole('article').filter({ hasText: buddy.displayName })).toBeVisible();
    await walker.signUp(roundId);

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(page.getByRole('region', { name: 'Je volgende ronde' })).toContainText(buddy.displayName);
});
