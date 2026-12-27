import { CONFIG, expect, mockApi, tabTo, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const MEMBER_CONFIG = {
    ...CONFIG,
    privacyUrl: 'https://example.org/privacy',
    accessibilityUrl: 'https://example.org/accessibility',
    contactLinks: [],
    version: 'v4.0.0',
};
const PRIVACY = 'Privacyverklaring (opent in een nieuw tabblad)';
const ACCESSIBILITY = 'Toegankelijkheidsverklaring (opent in een nieuw tabblad)';

async function openAccount(page, config = {}, me = MARY) {
    await mockApi(page, { ...startAnswers({ me }), 'GET /config': { ...MEMBER_CONFIG, ...config } });
    await page.goto('/app/#/account');
    await expect(page.getByRole('heading', { level: 1, name: 'Mijn account' })).toBeVisible();
}

/** The rows of a group as [name, address], in the order of the screen. */
const rowsOf = (page, group) => page.getByRole('region', { name: group }).getByRole('link')
    .evaluateAll((links) => links.map((link) => [link.textContent.trim().replace(/\s+/g, ' '), link.getAttribute('href')]));

test('the account has every setting and every page with information, in order', async ({ page }) => {
    await openAccount(page);

    expect(await rowsOf(page, 'Instellingen')).toEqual([
        ['Mijn gegevens', '#/account/details'],
        ['Meldingen', '#/account/notifications'],
        ['Weergave', '#/account/display'],
        ['Taal', '#/account/language'],
        ['Koppelingen', '#/account/integrations'],
    ]);
    expect(await rowsOf(page, 'Informatie')).toEqual([
        ['Spoed en contact', '#/help'],
        ['Handleiding voor lopers', '#/handbook'],
        ['App op de telefoon', '#/account/install-app'],
        ['Mijn activiteit', '#/account/activity'],
        [PRIVACY, 'https://example.org/privacy'],
        [ACCESSIBILITY, 'https://example.org/accessibility'],
    ]);
});

test('the account names the member, their address and the version of the app', async ({ page }) => {
    await openAccount(page, {}, { ...MARY, displayName: 'Mary V.' });

    const main = page.getByRole('main');
    await expect(main.getByText('Mary Vermeer', { exact: true })).toBeVisible();
    await expect(main.getByText('mary@example.org', { exact: true })).toBeVisible();
    await expect(main.getByText('MV', { exact: true })).toBeVisible();
    await expect(main.getByText('Versie v4.0.0', { exact: true })).toBeVisible();
});

test('a build without a version says so in the language of the member', async ({ page }) => {
    await openAccount(page, { version: 'unknown' });

    await expect(page.getByText('Versie onbekend', { exact: true })).toBeVisible();
});

test('the statements of the association open in a new tab that cannot reach the app', async ({ page }) => {
    await openAccount(page);

    for (const name of [PRIVACY, ACCESSIBILITY]) {
        await expect(page.getByRole('link', { name })).toHaveAttribute('target', '_blank');
        await expect(page.getByRole('link', { name })).toHaveAttribute('rel', 'noopener');
    }
});

for (const [missing, absent, present] of [
    ['privacyUrl', PRIVACY, ACCESSIBILITY],
    ['accessibilityUrl', ACCESSIBILITY, PRIVACY],
]) {
    test(`without ${missing} only the link to that statement is missing`, async ({ page }) => {
        await openAccount(page, { [missing]: null });

        await expect(page.getByRole('link', { name: present })).toBeVisible();
        await expect(page.getByRole('link', { name: absent })).toHaveCount(0);
    });
}

test('the account has one heading of the first level, which gets the focus', async ({ page }) => {
    await mockApi(page, startAnswers());
    await page.goto('/app/#/calendar');

    await page.getByRole('link', { name: /Mijn account/ }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Mijn account' })).toBeFocused();
    await expect(page.locator('h1')).toHaveCount(1);
});

// The walks that set a password, create an integration and choose a language start at these pages.
for (const [english, title] of [
    ['My details', 'Mijn gegevens'],
    ['Integrations', 'Koppelingen'],
    ['Language', 'Taal'],
]) {
    test(`a walker goes from Start to ${english} with the keyboard alone`, async ({ page }) => {
        await mockApi(page, { ...startAnswers(), 'GET /config': MEMBER_CONFIG, 'GET /me/tokens': { tokens: [] } });
        await page.goto('/app/');
        await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();

        await tabTo(page, page.getByRole('link', { name: /^Mijn account/ }));
        await page.keyboard.press('Enter');
        await expect(page.getByRole('heading', { level: 1, name: 'Mijn account' })).toBeFocused();
        await tabTo(page, page.getByRole('region', { name: 'Instellingen' }).getByRole('link', { name: title, exact: true }));
        await page.keyboard.press('Enter');

        await expect(page.getByRole('heading', { level: 1, name: title, exact: true })).toBeFocused();
    });
}
