import { json } from 'node:stream/consumers';
import { createWalker } from '../../support/backend.js';
import { startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, mockApi, tabTo, test } from '../../support/test.js';

const EXPORT = [200, { profile: { name: 'Mary Vermeer' } }, { 'Content-Disposition': 'attachment; filename=buurtpreventie-gegevens-2026-12-25-2047.json' }];

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Mijn gegevens downloaden' });
const download = (page) => page.getByRole('button', { name: 'Download mijn gegevens' });

async function openDownload(page, answers = {}) {
    const calls = await mockApi(page, { ...startAnswers(), 'GET /me/export': EXPORT, ...answers });
    await page.goto('/app/#/account/details');
    await page.getByRole('link', { name: 'Mijn gegevens downloaden' }).click();
    await expect(heading(page)).toBeFocused();

    return calls;
}

test('the page says what is in the file and fetches nothing by itself', async ({ page }) => {
    const calls = await openDownload(page);

    await expect(page.getByText('Je krijgt één bestand met alles wat de app over jou bewaart.')).toBeVisible();
    await expect(page.getByRole('region', { name: 'Dit zit erin' }).getByRole('listitem')).toHaveText([
        'Je naam, e-mailadres, telefoon en adres',
        'Je rondes en aanmeldingen',
        'De resultaten en opmerkingen die je plaatste',
        'Je activiteit van de afgelopen tijd',
        'Je koppelingen en je laatste login',
    ]);
    await expect(page.getByText('Je krijgt een JSON-bestand. Dat open je op een computer met een programma voor tekst, zoals Kladblok.')).toBeVisible();
    expect(calls.map(({ key }) => key)).not.toContain('GET /me/export');
});

test('the file has the name the API gives it, and the page stays', async ({ page }) => {
    await openDownload(page);

    const [file] = await Promise.all([page.waitForEvent('download'), download(page).click()]);

    expect(file.suggestedFilename()).toBe('buurtpreventie-gegevens-2026-12-25-2047.json');
    expect(await json(await file.createReadStream())).toEqual(EXPORT[1]);
    await expect(heading(page)).toBeVisible();
});

test('a second tap while the answer is slow downloads the file once', async ({ page }) => {
    const calls = await openDownload(page);
    const files = [];
    page.on('download', (file) => files.push(file));

    await Promise.all([page.waitForEvent('download'), clickTwice(page, download(page))]);
    await page.getByRole('link', { name: 'Start', exact: true }).click();
    await expect(heading(page)).toHaveCount(0);

    expect(files).toHaveLength(1);
    expect(calls.filter(({ key }) => key === 'GET /me/export')).toHaveLength(1);
});

test('a walker gets the file with the keyboard alone', async ({ page }) => {
    await mockApi(page, { ...startAnswers(), 'GET /me/export': EXPORT });
    await page.goto('/app/#/account/details');
    await tabTo(page, page.getByRole('link', { name: 'Mijn gegevens downloaden' }));
    await page.keyboard.press('Enter');
    await expect(heading(page)).toBeFocused();

    await tabTo(page, download(page));
    const [file] = await Promise.all([page.waitForEvent('download'), page.keyboard.press('Enter')]);

    expect(await json(await file.createReadStream())).toEqual(EXPORT[1]);
    await expect(download(page)).toBeFocused();
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the page says so when ${state}, and the next tap downloads the file`, async ({ page }) => {
        let next = answer;
        await openDownload(page, { 'GET /me/export': () => next });
        await download(page).click();
        await expect(page.getByRole('alert')).toHaveText(message);
        next = EXPORT;

        await Promise.all([page.waitForEvent('download'), download(page).click()]);

        await expect(page.getByRole('alert')).toHaveCount(0);
    });
}

test('a session that ended asks to log in', async ({ page }) => {
    await openDownload(page, { 'GET /me/export': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] });

    await download(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('a walker downloads their own data', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/details/download');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.getByRole('button', { name: 'Inloggen' }).click();

    const [file] = await Promise.all([page.waitForEvent('download'), download(page).click()]);

    expect(file.suggestedFilename()).toMatch(/^buurtpreventie-gegevens-\d{4}-\d{2}-\d{2}-\d{4}\.json$/);
    expect((await json(await file.createReadStream())).profile.email).toBe(walker.email);
});
