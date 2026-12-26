import { expectGoodAppearance } from '../../support/appearance.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

async function openLogin(page, answers = {}) {
    await mockApi(page, {
        'GET /config': { ...CONFIG, privacyUrl: 'https://example.org/privacy' },
        'GET /me': refused('unauthorized'),
        'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
        ...answers,
    });
    await page.goto('/app/');
    await expect(page.getByLabel('E-mailadres')).toBeVisible();
}

test('the login page', async ({ page }) => {
    await openLogin(page);

    await expectGoodAppearance(page);
});

for (const [state, answer] of [['a wrong password', refused('login_failed')], ['too many wrong passwords', [429, {}, { 'Retry-After': '900' }]]]) {
    test(`the login page after ${state}`, async ({ page }) => {
        await openLogin(page, { 'POST /auth/login': answer });
        await page.getByLabel('E-mailadres').fill('a.rather.long.address.of.a.walker@neighbourhood.example.org');
        await page.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
        await page.getByRole('button', { name: 'Inloggen' }).click();
        await expect(page.getByRole('alert')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

test('the login page with empty fields', async ({ page }) => {
    await openLogin(page);
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(page.getByText('Vul je wachtwoord in.')).toBeVisible();

    await expectGoodAppearance(page);
});

for (const [state, answer] of [
    ['before a code', null],
    ['after a wrong code', refused('login_code_wrong', { attemptsLeft: 4 })],
    ['after an expired code', refused('login_code_ended')],
    ['after the last wrong code', refused('login_code_wrong', { attemptsLeft: 0 })],
]) {
    test(`the code page ${state}`, async ({ page }) => {
        await openLogin(page, { 'POST /auth/login-code/verify': answer });
        await page.getByLabel('E-mailadres').fill('a.rather.long.address.of.a.walker@neighbourhood.example.org');
        await page.getByRole('button', { name: 'Stuur me een code per mail' }).click();
        await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();
        if (answer) {
            await page.getByLabel('Code uit de e-mail').fill('123456');
            await page.getByRole('button', { name: 'Inloggen' }).click();
            await expect(page.getByRole('alert')).toBeVisible();
        }

        await expectGoodAppearance(page);
    });
}
