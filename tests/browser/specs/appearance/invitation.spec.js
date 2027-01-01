import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const STANDARD_TEXT = 'Welkom bij de buurtpreventie. Hier zie je welke rondes nog een loopmaatje zoeken. Loop je mee? Meld je dan aan bij een ronde.';
const LONGEST_TEXT = 'Wij lopen elke avond een ronde. '.repeat(63).slice(0, 2000);
const refused = (code, more = {}, status = 422) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

async function openInvitation(page, { welcomeText = STANDARD_TEXT, ...answers } = {}) {
    let member = null;
    await mockApi(page, {
        ...startAnswers(),
        'GET /config': { ...CONFIG, welcomeText: [{ language: 'nl', text: welcomeText }] },
        'GET /me': () => member || refused('unauthorized', {}, 401),
        'POST /auth/invitation': () => { member = { ...MARY, recentlyAuthenticated: true, email: 'a.rather.long.address.of.a.walker@neighbourhood.example.org' }; return [204]; },
        ...answers,
    });
    await page.goto('/app/#/welcome/bpi_0123456789abcdef');
    await expect(page.getByRole('heading', { level: 1, name: 'Welkom' })).toBeVisible();
}

const logIn = (page) => page.getByRole('button', { name: 'Inloggen' }).click();

for (const [name, welcomeText] of [
    ['the standard text', STANDARD_TEXT],
    ['a text of two paragraphs with the marks of HTML', 'Welkom <b>allemaal</b> & tot snel.\n\nBel 099 123 45 67 als je een vraag hebt.'],
]) {
    test(`the welcome page with ${name}`, async ({ page }) => {
        await openInvitation(page, { welcomeText });

        await expectGoodAppearance(page);
    });
}

test('the welcome page with a text of 2,000 characters shows all of it above the button', async ({ page }) => {
    await openInvitation(page, { welcomeText: LONGEST_TEXT });

    const text = page.getByText(LONGEST_TEXT.trim());
    const [textBox, buttonBox] = [await text.boundingBox(), await page.getByRole('button', { name: 'Inloggen' }).boundingBox()];
    expect(await text.evaluate((element) => element.scrollHeight - element.clientHeight)).toBe(0);
    expect(buttonBox.y).toBeGreaterThanOrEqual(textBox.y + textBox.height);
    await expectGoodAppearance(page);
});

test('the welcome page after a failure', async ({ page }) => {
    await openInvitation(page, { 'POST /auth/invitation': 'no connection' });
    await logIn(page);
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});

test('the welcome page for a member who is logged in', async ({ page }) => {
    await openInvitation(page, { 'GET /me': { ...MARY, email: 'a.rather.long.address.of.a.walker@neighbourhood.example.org' } });
    await expect(page.getByRole('button', { name: 'Uitloggen en uitnodiging gebruiken' })).toBeVisible();

    await expectGoodAppearance(page);
});

test('the login page after an ended invitation', async ({ page }) => {
    const title = 'Deze uitnodiging werkt niet meer. Vraag een inlogcode aan, of vraag de beheerder om een nieuwe uitnodiging.';
    await openInvitation(page, { 'POST /auth/invitation': refused('invitation_ended', { title }, 401) });
    await logIn(page);
    await expect(page.getByText(title)).toBeVisible();

    await expectGoodAppearance(page);
});

for (const [state, answer, message] of [
    ['before a password', null, null],
    ['after a password that is easy to guess', refused('password_too_weak', { title: 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.' }), /te makkelijk te raden/],
    ['after a failure', [500, {}], /Er ging iets mis/],
]) {
    test(`the page to choose a password ${state}`, async ({ page }) => {
        await openInvitation(page, { 'PUT /me/password': answer });
        await logIn(page);
        await expect(page.getByRole('heading', { level: 1, name: 'Je bent ingelogd.' })).toBeVisible();
        if (answer) {
            await page.getByLabel('Nieuw wachtwoord').fill('lantern bicycle harbour');
            await page.getByRole('button', { name: 'Wachtwoord opslaan' }).click();
            await expect(page.getByText(message)).toBeVisible();
        }

        await expectGoodAppearance(page);
    });
}

test('the page for the code before a password looks as it does for a visitor', async ({ page }) => {
    const privacyUrl = 'https://example.org/privacy';
    await mockApi(page, {
        ...startAnswers(),
        'GET /config': { ...CONFIG, privacyUrl },
        'POST /auth/login-code': [202, { challengeId: '0123456789abcdef0123456789abcdef' }],
    });
    await page.goto('/app/#/welcome');
    await expect(page.getByRole('heading', { level: 1, name: 'Vul de code in' })).toBeVisible();
    await expectGoodAppearance(page);

    await page.getByRole('button', { name: 'Stuur een nieuwe code' }).click();

    await expect(page.getByText('Is dit adres bij ons bekend?')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Privacyverklaring' })).toBeVisible();
    await expect(page.getByRole('navigation')).toHaveCount(0);
    await expectGoodAppearance(page);
});
