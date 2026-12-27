import { MARY, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, tabTo, test } from '../../support/test.js';

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
const ANDROID = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36';

const phone = (page, name) => page.getByRole('group', { name: 'Welke telefoon heb je?' }).getByRole('radio', { name });
const steps = (page, name) => page.getByRole('region', { name }).getByRole('listitem').locator('.step-text');
const note = (page, start) => page.getByRole('main').getByText(start);

async function openInstallApp(page, me = MARY) {
    await mockApi(page, startAnswers({ me }));
    await page.goto('/app/#/account/install-app');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
}

test.describe('on an iPhone', () => {
    test.use({ userAgent: IPHONE });

    test('the steps for Safari are chosen', async ({ page }) => {
        await openInstallApp(page);

        await expect(page.getByText('Zet deze app op het beginscherm van je telefoon. Dan open je hem met één tik, net als een gewone app. Je hoeft niets te downloaden.')).toBeVisible();
        await expect(phone(page, 'iPhone')).toBeChecked();
        await expect(steps(page, 'iPhone, met Safari')).toHaveText([
            'Open deze website in Safari.',
            'Tik onderin op Delen .',
            'Kies Zet op beginscherm . Zie je dat niet? Scroll dan omlaag.',
            'Tik rechtsboven op Voeg toe.',
        ]);
        await expect(page.getByRole('main').locator('strong')).toHaveText(['Delen', 'Zet op beginscherm', 'Voeg toe']);
        await expect(note(page, 'Op een iPhone log je in de app één keer opnieuw in. Daarna blijf je ingelogd.')).toBeVisible();
    });
});

test.describe('on an Android phone', () => {
    test.use({ userAgent: ANDROID });

    test('the steps for Chrome are chosen', async ({ page }) => {
        await openInstallApp(page);

        await expect(phone(page, 'Android')).toBeChecked();
        await expect(steps(page, 'Android, met Chrome')).toHaveText([
            'Open deze website in Chrome.',
            'Tik rechtsboven op het menu.',
            'Kies Toevoegen aan startscherm of App installeren.',
            'Tik op Installeren.',
        ]);
        await expect(page.getByRole('main').locator('strong')).toHaveText(['Toevoegen aan startscherm', 'App installeren', 'Installeren']);
        await expect(note(page, 'Zie je de keuze niet? Werk Chrome dan bij via de Play Store.')).toBeVisible();
    });
});

test('a device that is neither gets the steps for an iPhone, and can switch with the keyboard', async ({ page }) => {
    await openInstallApp(page);
    await expect(phone(page, 'iPhone')).toBeChecked();

    await tabTo(page, phone(page, 'iPhone'));
    await page.keyboard.press('ArrowRight');

    await expect(phone(page, 'Android')).toBeChecked();
    await expect(phone(page, 'Android')).toBeFocused();
    await expect(steps(page, 'Android, met Chrome')).toHaveCount(4);
    await expect(page.getByRole('region', { name: 'iPhone, met Safari' })).toHaveCount(0);

    await phone(page, 'iPhone').check();

    await expect(steps(page, 'iPhone, met Safari')).toHaveCount(4);
});

test('the steps are in English for a member who reads English', async ({ page }) => {
    await openInstallApp(page, { ...MARY, language: 'en' });

    await expect(steps(page, 'iPhone, with Safari')).toHaveText([
        'Open this website in Safari.',
        'Tap Share at the bottom.',
        'Choose Add to Home Screen . Do you not see it? Then scroll down.',
        'Tap Add at the top right.',
    ]);
    await expect(page.getByRole('main').locator('strong')).toHaveText(['Share', 'Add to Home Screen', 'Add']);
});

// iOS tells an installed app through navigator.standalone, other browsers through the display mode.
for (const [way, install] of [
    ['on an iPhone', () => Object.defineProperty(Navigator.prototype, 'standalone', { get: () => true })],
    ['as a browser tells it', () => {
        const matchMedia = window.matchMedia.bind(window);
        window.matchMedia = (query) => (query === '(display-mode: standalone)' ? { matches: true } : matchMedia(query));
    }],
]) {
    test(`the installed app ${way} says that it is in use, without a choice or steps`, async ({ page }) => {
        await page.addInitScript(install);

        await openInstallApp(page);

        await expect(page.getByText('Je gebruikt de app al.')).toBeVisible();
        await expect(page.getByRole('radio')).toHaveCount(0);
        await expect(page.getByRole('main').getByRole('listitem')).toHaveCount(0);
        await expect(note(page, 'Op een iPhone')).toHaveCount(0);
    });
}
