import { expectGoodAppearance } from '../../support/appearance.js';
import { CREATED, integration } from '../../support/integrations.js';
import { MARY, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, test } from '../../support/test.js';

const LONG_NAME = 'Neighbourhoodwatchcalendarsynchronisation of the shared computer in the community centre, second floor';
const TOKENS = [
    integration(1),
    integration(2, { name: LONG_NAME.slice(0, 100), scopes: ['read', 'write', 'admin'], lastUsedAt: '2026-11-02T09:30:00+01:00' }),
    integration(3, { name: 'Weekly script', expiresAt: '2026-11-01T00:00:00+01:00' }),
];
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

async function openIntegrations(page, answers = {}) {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, {
        ...startAnswers(),
        'GET /me/tokens': { tokens: TOKENS },
        'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
        'POST /me/tokens': CREATED,
        ...answers,
    });
    await page.goto('/app/#/account/integrations');
    await expect(page.locator('.card')).not.toHaveCount(0);
}

async function openForm(page, answers = {}) {
    await openIntegrations(page, { 'GET /me': { ...MARY, recentlyAuthenticated: true }, ...answers });
    await page.locator('a[href="#/account/integrations/new"]').click();
    await expect(page.locator('#name')).toBeVisible();
}

for (const [state, answers] of [
    ['of a member with active and expired ones', {}],
    ['of a member with active and expired ones, in English', { 'GET /me': { ...MARY, language: 'en' } }],
    ['of a member without one', { 'GET /me/tokens': { tokens: [] } }],
    ['that the admin switched off', { 'GET /me/tokens': { tokens: TOKENS, apiAccess: false } }],
]) {
    test(`the integrations ${state}`, async ({ page }) => {
        await openIntegrations(page, answers);

        await expectGoodAppearance(page);
    });
}

for (const [state, answer] of [['one is revoked', [204]], ['a failure', [500, {}]]]) {
    test(`the integrations after ${state}`, async ({ page }) => {
        await openIntegrations(page, { [`DELETE /me/tokens/${TOKENS[1].id}`]: answer });
        await page.getByRole('link', { name: `Intrekken, ${TOKENS[1].name}` }).click();
        await page.getByRole('button', { name: 'Intrekken', exact: true }).click();
        await expect(page.locator('.problem-bar, .notice')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

for (const language of ['nl', 'en']) {
    test(`the question whether to revoke one with a long name in ${language}`, async ({ page }) => {
        await openIntegrations(page, { 'GET /me': { ...MARY, language } });
        await page.locator(`a[href$="${TOKENS[1].id}/revoke"]`).click();
        await expect(page.locator('.button-danger')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

test('the page that asks for a code before a new integration', async ({ page }) => {
    await openIntegrations(page);
    await page.getByRole('link', { name: 'Nieuwe koppeling maken' }).click();
    await expect(page.locator('#code')).toBeVisible();

    await expectGoodAppearance(page);
});

test('the page that asks for a code after a wrong one', async ({ page }) => {
    await openIntegrations(page, { 'POST /auth/confirm': refused('login_code_wrong', { attemptsLeft: 4 }) });
    await page.getByRole('link', { name: 'Nieuwe koppeling maken' }).click();
    await page.getByLabel('Code uit de e-mail').fill('48291375');
    await page.getByRole('button', { name: 'Bevestigen' }).click();
    await expect(page.locator('.field-error')).toBeVisible();

    await expectGoodAppearance(page);
});

for (const language of ['nl', 'en']) {
    test(`the form for a new integration in ${language}`, async ({ page }) => {
        await openForm(page, { 'GET /me': { ...MARY, language, recentlyAuthenticated: true } });

        await expectGoodAppearance(page);
    });

    test(`a new integration with a long name in ${language}`, async ({ page }) => {
        await openForm(page, { 'GET /me': { ...MARY, language, recentlyAuthenticated: true } });
        await page.locator('#name').fill(LONG_NAME);
        await page.locator('#read-and-change').check();
        await page.locator('button[type="submit"]').click();
        await expect(page.locator('#secret')).toBeVisible();

        await expectGoodAppearance(page);
    });
}

test('the form for a new integration without a name and a day', async ({ page }) => {
    await openForm(page);
    await page.getByLabel('Werkt tot').fill('');
    await page.getByRole('button', { name: 'Koppeling maken' }).click();
    await expect(page.locator('.field-error')).toHaveCount(2);

    await expectGoodAppearance(page);
});
