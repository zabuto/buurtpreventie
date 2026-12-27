import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const MEMBER_CONFIG = {
    ...CONFIG,
    privacyUrl: 'https://example.org/privacy',
    accessibilityUrl: 'https://example.org/accessibility',
    contactLinks: [],
    version: 'v4.0.0+74466b0',
};

async function openAccount(page, answers = {}) {
    await mockApi(page, { ...startAnswers(), 'GET /config': MEMBER_CONFIG, ...answers });
    await page.goto('/app/#/account');
    await expect(page.getByRole('button', { name: /Uitloggen|Log out/ })).toBeVisible();
}

for (const [state, answers] of [
    ['with everything on it', {}],
    ['in English', { 'GET /me': { ...MARY, language: 'en' } }],
    ['with a long name and address', {
        'GET /me': {
            ...MARY,
            name: 'Maximiliana-Alexandrina van den Bovenkamp',
            displayName: 'Maximiliana-Alexandrina van den Bovenkamp',
            email: 'a.rather.long.address.of.a.walker@neighbourhood.example.org',
        },
    }],
]) {
    test(`the account ${state}`, async ({ page }) => {
        await openAccount(page, answers);

        await expectGoodAppearance(page);
    });
}

test('the account after a logout without a connection', async ({ page }) => {
    await openAccount(page, { 'POST /auth/logout': 'no connection' });
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});
