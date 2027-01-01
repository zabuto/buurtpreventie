import { createWalker } from '../../support/backend.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, hold, mockApi, tabTo, test } from '../../support/test.js';

const WITH_PHONE = { ...MARY, displayName: 'Mary V.', phone: '06 00 00 00 00', address: 'Example Lane 1', consentContactShare: true };
const refused = (code, more = {}, status = 422) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Mijn gegevens', exact: true });
const phone = (page) => page.getByLabel('Telefoonnummer');
const address = (page) => page.getByLabel('Adres', { exact: true });
const consent = (page) => page.getByRole('checkbox', { name: 'Andere lopers mogen mijn telefoon en adres zien' });
const save = (page) => page.getByRole('button', { name: 'Opslaan', exact: true });
const preview = (page) => page.getByRole('region', { name: 'Zo zien andere lopers jou' }).getByRole('paragraph');
const changed = (calls) => calls.filter(({ key }) => key === 'PATCH /me').map(({ body }) => body);

async function openDetails(page, me = MARY, answers = {}) {
    const calls = await mockApi(page, { ...startAnswers({ me }), 'PATCH /me': [204], ...answers });
    await page.goto('/app/#/account/details');
    await expect(heading(page)).toBeVisible();

    return calls;
}

for (const [who, more, role, certificate] of [
    ['a walker with a certificate', { certified: true }, 'Loper', 'Ja'],
    ['a coordinator who walks, without a certificate', { roles: ['walker', 'coordinator'] }, 'Loper, Coördinator', 'Nee'],
    ['an analyst', { roles: ['analyst'] }, 'Analist', 'Nee'],
    ['an admin', { roles: ['admin'] }, 'Beheerder', 'Nee'],
    ['a member without a role', { roles: [] }, 'Geen', 'Nee'],
]) {
    test(`${who} reads what the admin keeps`, async ({ page }) => {
        await openDetails(page, { ...MARY, ...more });

        await expect(page.getByRole('term')).toHaveText(['Naam', 'E-mailadres', 'Rol', 'Certificaat']);
        await expect(page.getByRole('definition')).toHaveText(['Mary Vermeer', 'mary@example.org', role, certificate]);
        await expect(page.getByText('Klopt er iets niet? De beheerder kan dit wijzigen.')).toBeVisible();
    });
}

for (const [state, more, lines] of [
    ['who shares a phone number and an address', {}, ['Mary V.', 'Telefoon: 06 00 00 00 00', 'Adres: Example Lane 1']],
    ['who shares without an address', { address: null }, ['Mary V.', 'Telefoon: 06 00 00 00 00']],
    ['who shares without a phone number', { phone: null }, ['Mary V.', 'Adres: Example Lane 1']],
    ['who shares nothing', { consentContactShare: false }, ['Mary V.']],
]) {
    test(`the preview of a walker ${state} has a line for what others see and no other`, async ({ page }) => {
        await openDetails(page, { ...WITH_PHONE, ...more });

        await expect(preview(page)).toHaveText(lines);
    });
}

test('the preview follows the form before anything is saved', async ({ page }) => {
    const calls = await openDetails(page, WITH_PHONE);

    await address(page).fill('   ');
    await phone(page).fill('099 123 45 67');
    await expect(preview(page)).toHaveText(['Mary V.', 'Telefoon: 099 123 45 67']);
    await consent(page).uncheck();
    await expect(preview(page)).toHaveText(['Mary V.']);
    await consent(page).check();
    await expect(preview(page)).toHaveText(['Mary V.', 'Telefoon: 099 123 45 67']);

    expect(changed(calls)).toEqual([]);
});

test('an address with the marks of HTML stays text in the preview', async ({ page }) => {
    await openDetails(page, WITH_PHONE);

    await address(page).fill('<img src="x"> & <b>1</b>');

    await expect(preview(page).last()).toHaveText('Adres: <img src="x"> & <b>1</b>');
    await expect(page.getByRole('main').locator('img, b')).toHaveCount(0);
});

// With forced colours a tick that is only transparent would show in an empty box too.
test('the box has a tick only when it is checked', async ({ page }) => {
    await page.emulateMedia({ forcedColors: 'active' });
    await openDetails(page, WITH_PHONE);
    const tick = page.locator('.check-box svg');
    await expect(tick).toBeVisible();

    await consent(page).uncheck();

    await expect(tick).toBeHidden();
});

test('only what changed is saved, once, and an emptied field is removed', async ({ page }) => {
    const calls = await openDetails(page, WITH_PHONE);
    await phone(page).fill(' 099  123 45 67 ');
    await address(page).fill('');

    await clickTwice(page, save(page));

    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
    await expect(phone(page)).toHaveValue('099 123 45 67');
    expect(changed(calls)).toEqual([{ phone: '099 123 45 67', address: null }]);
    await consent(page).uncheck();
    await save(page).click();
    await expect.poll(() => changed(calls)).toEqual([{ phone: '099 123 45 67', address: null }, { consentContactShare: false }]);
});

test('the form has what was saved for a walker who left the page and came back while it was being saved', async ({ page }) => {
    const calls = await openDetails(page, WITH_PHONE);
    await phone(page).fill('099 123 45 67');
    const release = await hold(page, '**/api/v1/me');
    await save(page).click();
    await page.evaluate(() => { location.hash = '#/account'; });
    await expect(page.getByRole('heading', { level: 1, name: 'Mijn account' })).toBeVisible();
    await page.evaluate(() => { location.hash = '#/account/details'; });
    await expect(phone(page)).toHaveValue('06 00 00 00 00');

    release();

    await expect(phone(page)).toHaveValue('099 123 45 67');
    await expect(preview(page)).toHaveText(['Mary V.', 'Telefoon: 099 123 45 67', 'Adres: Example Lane 1']);
    await save(page).click();
    await expect.poll(() => changed(calls)).toEqual([{ phone: '099 123 45 67' }, {}]);
});

test('what was saved is there on returning to the page', async ({ page }) => {
    await openDetails(page);
    await phone(page).fill('099 123 45 67');
    await save(page).click();
    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');

    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('link', { name: 'Mijn gegevens' }).click();

    await expect(heading(page)).toBeFocused();
    await expect(phone(page)).toHaveValue('099 123 45 67');
});

for (const [state, answer, field, reason] of [
    ['a phone number that is none', refused('invalid_phone_number', { title: 'Dit telefoonnummer klopt niet.' }), phone, 'Dit telefoonnummer klopt niet.'],
    ['an address that is too long', refused('invalid_input', { violations: [{ field: 'address', message: 'Dit adres is te lang.' }] }), address, 'Dit adres is te lang.'],
]) {
    test(`${state} keeps its field, with the reason`, async ({ page }) => {
        await openDetails(page, MARY, { 'PATCH /me': answer });
        await field(page).fill('12');

        await save(page).click();

        await expect(field(page)).toBeFocused();
        await expect(field(page)).toHaveAccessibleDescription(reason);
        await expect(field(page)).toHaveAttribute('aria-invalid', 'true');
        await expect(field(page)).toHaveValue('12');
        await expect(page.locator('[aria-invalid]')).toHaveCount(1);
    });
}

test('a refused phone number is told to a walker who left the page while it was being saved', async ({ page }) => {
    await openDetails(page, MARY, { 'PATCH /me': refused('invalid_phone_number', { title: 'Dit telefoonnummer klopt niet.' }) });
    await phone(page).fill('12');
    const release = await hold(page, '**/api/v1/me');
    await save(page).click();
    await page.evaluate(() => { location.hash = '#/account'; });
    await expect(page.getByRole('heading', { level: 1, name: 'Mijn account' })).toBeVisible();

    release();

    await expect(page.getByRole('alert')).toHaveText('Dit telefoonnummer klopt niet.');
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the form keeps what was filled in when ${state}`, async ({ page }) => {
        let next = answer;
        await openDetails(page, MARY, { 'PATCH /me': () => next });
        await phone(page).fill('099 123 45 67');

        await save(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(phone(page)).toHaveValue('099 123 45 67');
        next = [204];
        await save(page).click();
        await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
        await expect(page.getByRole('alert')).toHaveCount(0);
    });
}

test('a session that ended while saving asks to log in', async ({ page }) => {
    await openDetails(page, MARY, { 'PATCH /me': refused('unauthorized', {}, 401) });

    await save(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('a walker shares a phone number with the keyboard, which the app keeps', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/details');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.keyboard.press('Enter');
    await expect(heading(page)).toBeFocused();

    await tabTo(page, phone(page));
    await page.keyboard.type('12');
    await page.keyboard.press('Enter');
    await expect(phone(page)).toHaveAccessibleDescription('Dit telefoonnummer klopt niet.');
    await page.keyboard.type('3 456 789');
    await tabTo(page, consent(page));
    await page.keyboard.press('Space');
    await tabTo(page, save(page));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
    await page.reload();

    await expect(phone(page)).toHaveValue('123 456 789');
    await expect(consent(page)).toBeChecked();
    // Saving without a change is no error.
    await save(page).click();
    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
});

test('a page zoomed in to 400% shows that the change is saved', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 256 });
    await mockApi(page, { ...startAnswers(), 'PATCH /me': [204] });
    await page.goto('/app/#/account/details');

    await tabTo(page, page.getByRole('button', { name: /Opslaan/ }));
    await page.keyboard.press('Enter');

    await expect(page.getByText('Je gegevens zijn opgeslagen.')).toBeInViewport({ ratio: 1 });
    await expect(page.getByRole('button', { name: /Opslaan/ })).toBeInViewport({ ratio: 1 });
});
