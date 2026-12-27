import { createWalker } from '../../support/backend.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, mockApi, tabTo, test } from '../../support/test.js';

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Meldingen' });
const openRounds = (page) => page.getByRole('checkbox', { name: 'Mail over rondes die een loopmaatje zoeken' });
const save = (page) => page.getByRole('button', { name: 'Opslaan', exact: true });
const changed = (calls) => calls.filter(({ key }) => key === 'PATCH /me').map(({ body }) => body);

async function openNotifications(page, me = MARY, answers = {}) {
    const calls = await mockApi(page, { ...startAnswers({ me }), 'PATCH /me': [204], ...answers });
    await page.goto('/app/#/account/notifications');
    await expect(heading(page)).toBeVisible();

    return calls;
}

test('a member reads where mail goes, what the box does and which mail always comes', async ({ page }) => {
    await openNotifications(page);

    await expect(page.getByRole('main').getByText('Berichten komen per mail naar')).toHaveText('Berichten komen per mail naar mary@example.org.');
    await expect(openRounds(page)).toHaveAccessibleDescription('Je krijgt een mail als een ronde een loopmaatje zoekt. Hooguit één mail per dag.');
    await expect(page.getByRole('region', { name: 'Deze krijg je altijd' }).getByRole('listitem')).toHaveText([
        'Een herinnering vóór je ronde.',
        'Een bericht als je loopmaatje zich afmeldt.',
        'Een code als je die aanvraagt om in te loggen.',
        'Een bericht als een ronde van jou niet doorgaat.',
        'Een bericht over je koppelingen, bijvoorbeeld als er een nieuwe is.',
    ]);
});

for (const [state, wantsMail] of [['wants', true], ['does not want', false]]) {
    test(`the box of a member who ${state} this mail says so`, async ({ page }) => {
        await openNotifications(page, { ...MARY, notifyOpenRounds: wantsMail });

        await expect(openRounds(page)).toBeChecked({ checked: wantsMail });
    });
}

test('the box counts only after "Opslaan", which sends it once', async ({ page }) => {
    const calls = await openNotifications(page);
    await openRounds(page).uncheck();
    expect(changed(calls)).toEqual([]);

    await clickTwice(page, save(page));

    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
    expect(changed(calls)).toEqual([{ notifyOpenRounds: false }]);
    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('link', { name: 'Meldingen' }).click();
    await expect(openRounds(page)).not.toBeChecked();
});

test('saving without a change sends no field, so it cannot undo a change from another device', async ({ page }) => {
    const calls = await openNotifications(page);

    await save(page).click();

    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
    expect(changed(calls)).toEqual([{}]);
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the box keeps the choice when ${state}`, async ({ page }) => {
        let next = answer;
        await openNotifications(page, MARY, { 'PATCH /me': () => next });
        await openRounds(page).uncheck();

        await save(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(openRounds(page)).not.toBeChecked();
        next = [204];
        await save(page).click();
        await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
        await expect(page.getByRole('alert')).toHaveCount(0);
    });
}

test('a session that ended while saving asks to log in', async ({ page }) => {
    await openNotifications(page, MARY, { 'PATCH /me': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] });

    await save(page).click();

    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
});

test('a walker turns the mail on with the keyboard, which the app keeps', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/notifications');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.keyboard.press('Enter');
    await expect(heading(page)).toBeFocused();
    await expect(openRounds(page)).not.toBeChecked();

    await tabTo(page, openRounds(page));
    await page.keyboard.press('Space');
    await tabTo(page, save(page));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('status')).toHaveText('Je gegevens zijn opgeslagen.');
    await page.reload();

    await expect(openRounds(page)).toBeChecked();
});
