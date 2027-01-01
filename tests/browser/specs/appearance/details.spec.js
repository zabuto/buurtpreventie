import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, test } from '../../support/test.js';

const SHARING = { ...MARY, displayName: 'Mary V.', phone: '06 00 00 00 00', address: 'Example Lane 1', consentContactShare: true, certified: true };
const LONG = {
    ...SHARING,
    name: 'Maximiliana-Alexandrina van den Bovenkamp',
    displayName: 'Maximiliana-Alexandrina van den Bovenkamp',
    email: 'a.rather.long.address.of.a.walker@neighbourhood.example.org',
    address: 'Neighbourhoodwatchexamplestreet 1234, 1234 AB Examplevillage-aan-den-IJssel',
    roles: ['walker', 'coordinator', 'analyst', 'admin'],
};
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

async function openDetails(page, answers = {}) {
    await mockApi(page, { ...startAnswers({ me: SHARING }), 'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }], ...answers });
    await page.goto('/app/#/account/details');
    await expect(page.locator('#consent')).toBeVisible();
}

for (const [state, me] of [
    ['of a walker who shares everything', SHARING],
    ['of a walker who shares nothing', { ...SHARING, consentContactShare: false }],
    ['with long values', LONG],
    ['in English', { ...LONG, language: 'en' }],
]) {
    test(`the own details ${state}`, async ({ page }) => {
        await openDetails(page, { 'GET /me': me });

        await expectGoodAppearance(page);
    });
}

for (const [state, answer] of [
    ['a phone number that is refused', refused('invalid_phone_number', { title: 'Dit telefoonnummer klopt niet.' }, 422)],
    ['a failure', [500, {}]],
    ['saving', [204]],
]) {
    test(`the own details after ${state}`, async ({ page }) => {
        await openDetails(page, { 'PATCH /me': answer });
        await page.getByRole('button', { name: 'Opslaan' }).click();
        await expect(page.locator('.field-error, .problem-bar, .notice')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

for (const [state, answers] of [
    ['before a code', {}],
    ['with a long address in English', { 'GET /me': { ...LONG, language: 'en' } }],
    ['for a member who logged in just now', { 'GET /me': { ...SHARING, recentlyAuthenticated: true } }],
    ['after too many requests for a code', { 'POST /auth/login-code': [429, {}, { 'Retry-After': '2520' }] }],
]) {
    test(`the page to set a password ${state}`, async ({ page }) => {
        await openDetails(page, answers);
        await page.locator('a[href="#/account/details/password"]').click();
        await expect(page.locator('#password')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

test('the page to set a password without a code on its way', async ({ page }) => {
    await openDetails(page);
    await page.goto('/app/#/account/details/password');
    await expect(page.getByText('Tik op "Stuur een nieuwe code".')).toBeVisible();

    await expectGoodAppearance(page);
});

for (const [state, answers, error] of [
    ['a wrong code', { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 4 }) }, /klopt niet/],
    ['a code that ended', { 'POST /auth/confirm': refused('login_code_ended') }, /werkt niet meer/],
    ['a weak password', { 'POST /auth/confirm': [204], 'PUT /me/password': refused('password_too_weak', { title: 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.' }, 422) }, /te raden/],
]) {
    test(`the page to set a password after ${state}`, async ({ page }) => {
        await openDetails(page, answers);
        await page.getByRole('link', { name: 'Wachtwoord instellen' }).click();
        await page.getByLabel('Code uit de e-mail').fill('48291375');
        await page.getByLabel('Nieuw wachtwoord').fill('lantern bicycle harbour');
        await page.getByRole('button', { name: 'Wachtwoord opslaan' }).click();
        await expect(page.getByText(error)).toBeVisible();

        await expectGoodAppearance(page);
    });
}

for (const language of ['nl', 'en']) {
    test(`the page to download the own data in ${language}`, async ({ page }) => {
        await openDetails(page, { 'GET /me': { ...SHARING, language } });
        await page.locator('a[href="#/account/details/download"]').click();
        await expect(page.locator('#contents')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

test('the page to download the own data after a failure', async ({ page }) => {
    await openDetails(page, { 'GET /me/export': 'no connection' });
    await page.getByRole('link', { name: 'Mijn gegevens downloaden' }).click();
    await page.getByRole('button', { name: 'Download mijn gegevens' }).click();
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});
