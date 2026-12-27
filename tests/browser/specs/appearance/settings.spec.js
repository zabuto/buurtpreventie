import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, test } from '../../support/test.js';

const LONG_ADDRESS = 'a.rather.long.address.of.a.walker@neighbourhood.example.org';

async function open(page, screen, answers = {}) {
    await mockApi(page, { ...startAnswers(), ...answers });
    await page.goto(`/app/#/account/${screen}`);
    await expect(page.locator('.screen-settings')).toBeVisible();
}

for (const language of ['nl', 'en']) {
    for (const screen of ['notifications', 'display', 'language']) {
        test(`the page ${screen} in ${language}`, async ({ page }) => {
            await open(page, screen, { 'GET /me': { ...MARY, language } });

            await expectGoodAppearance(page);
        });
    }
}

test('the notifications of a member with a long address, without the mail about open rounds', async ({ page }) => {
    await open(page, 'notifications', { 'GET /me': { ...MARY, email: LONG_ADDRESS, notifyOpenRounds: false } });

    await expectGoodAppearance(page);
});

for (const [state, answer] of [['saving', [204]], ['a failure', [500, {}]]]) {
    test(`the notifications after ${state}`, async ({ page }) => {
        await open(page, 'notifications', { 'PATCH /me': answer });
        await page.getByRole('button', { name: 'Opslaan' }).click();
        await expect(page.locator('.problem-bar, .notice')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

// The choice overrules the colours of the phone, which these tests run in both.
for (const [scheme, size] of [['Licht', 'Groot'], ['Donker', 'Extra groot']]) {
    test(`the display with "${scheme}" and "${size}" chosen`, async ({ page }) => {
        await open(page, 'display');
        await page.getByRole('radio', { name: scheme, exact: true }).check();
        await page.getByRole('radio', { name: size, exact: true }).check();

        await expectGoodAppearance(page);
    });
}

test('the language after a choice that could not be saved', async ({ page }) => {
    await open(page, 'language', { 'PATCH /me': [500, {}] });
    await page.getByRole('radio', { name: 'English' }).click();
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});
