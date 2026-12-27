import { expect, mockApi, tabTo, test } from '../../support/test.js';
import { gap, MARY, round, startAnswers } from '../../support/rounds.js';

const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const activeTab = (page) => page.getByRole('navigation', { name: 'Hoofdmenu' }).locator('[aria-current="page"]');

for (const [hash, title, tab] of [
    ['#/calendar', 'Kalender', 'Kalender'],
    ['#/my-rounds', 'Mijn rondes', 'Mijn rondes'],
    ['#/account', 'Mijn account', null],
    ['#/account/details', 'Mijn gegevens', null],
    ['#/account/details/password', 'Wachtwoord instellen', null],
    ['#/account/details/download', 'Mijn gegevens downloaden', null],
    ['#/account/notifications', 'Meldingen', null],
    ['#/account/display', 'Weergave', null],
    ['#/account/language', 'Taal', null],
    ['#/account/integrations', 'Koppelingen', null],
    ['#/account/integrations/new', 'Nieuwe koppeling maken', null],
    ['#/account/activity', 'Mijn activiteit', null],
    ['#/account/install-app', 'App op de telefoon', null],
    ['#/help', 'Spoed en contact', null],
    ['#/handbook', 'Handleiding voor lopers', null],
    ['#/welcome/0123456789abcdef', 'Welkom', null],
    ['#/rounds/0193a000-0000-7000-8000-000000000001', 'Ronde', null],
    ['#/unknown', 'Pagina niet gevonden', null],
]) {
    test(`a visit that starts on ${hash} shows that page with the right tab`, async ({ page }) => {
        await mockApi(page, startAnswers());

        await page.goto(`/app/${hash}`);

        await expect(heading(page, title)).toBeVisible();
        await expect(heading(page, title)).not.toBeFocused();
        await expect(page).toHaveTitle(`${title} - Neighbourhood Watch Example`);
        await expect(activeTab(page)).toHaveText(tab ? [tab] : []);
    });
}

// The app on a home screen has no back button of a browser.
for (const [hash, back = 'Mijn account'] of [
    ['#/rounds/new'],
    ['#/rounds/0193a000-0000-7000-8000-000000000001'],
    ['#/report/0193a000-0000-7000-8000-000000000001'],
    ['#/account/details'],
    ['#/account/details/password', 'Annuleren'],
    ['#/account/details/download', 'Mijn gegevens'],
    ['#/account/notifications'],
    ['#/account/display'],
    ['#/account/language'],
    ['#/account/integrations'],
    ['#/account/integrations/new', 'Annuleren'],
    ['#/account/integrations/0193b000-0000-7000-8000-000000000001/revoke', 'Annuleren'],
    ['#/account/activity'],
    ['#/account/install-app'],
    ['#/help'],
    ['#/handbook'],
]) {
    test(`${hash} has a way back of its own`, async ({ page }) => {
        await mockApi(page, startAnswers());

        await page.goto(`/app/${hash}`);

        const link = page.getByRole('banner').getByRole('link', { name: back, exact: true });
        await expect(link.or(page.getByRole('main').getByRole('button', { name: 'Terug' }))).toBeVisible();
    });
}

test('another page moves the focus to its heading and keeps the tab the walker came from', async ({ page }) => {
    await mockApi(page, startAnswers({ upcoming: [round('2099-11-19T19:00:00Z', ['Mary'])] }));
    await page.goto('/app/');

    await page.getByRole('region', { name: 'Je volgende ronde' }).getByRole('link').first().click();

    await expect(heading(page, 'Ronde')).toBeFocused();
    await expect(page).toHaveTitle('Ronde - Neighbourhood Watch Example');
    await expect(activeTab(page)).toHaveText(['Start']);
});

test('"Back" goes to the previous page, or to Start when there is none', async ({ page }) => {
    await mockApi(page, startAnswers());
    await page.goto('/app/#/calendar');
    await page.getByRole('link', { name: /Mijn account/ }).click();

    await page.getByRole('link', { name: 'Handleiding voor lopers' }).click();
    await page.getByRole('button', { name: 'Terug' }).click();
    await expect(heading(page, 'Mijn account')).toBeFocused();

    await page.goto('about:blank');
    await page.goto('/app/#/handbook');
    await page.getByRole('button', { name: 'Terug' }).click();
    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

test('"Back" goes to Start after going back to the first page of a visit', async ({ page }) => {
    await mockApi(page, startAnswers());
    await page.goto('/app/#/handbook');
    await page.getByRole('link', { name: 'Kalender' }).click();
    await expect(heading(page, 'Kalender')).toBeVisible();
    await page.goBack();
    await expect(heading(page, 'Handleiding voor lopers')).toBeVisible();

    await page.getByRole('button', { name: 'Terug' }).click();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

for (const [state, answer, title] of [
    ['the app fails', [500, {}], 'Hier liep iets mis'],
    ['there is no connection', 'no connection', 'Er ging iets mis'],
]) {
    test(`Start becomes a page of its own when ${state}`, async ({ page }) => {
        let gaps = answer;
        await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => gaps });

        await page.goto('/app/');

        await expect(heading(page, title)).toBeFocused();
        await expect(page).toHaveTitle(`${title} - Neighbourhood Watch Example`);
        await expect(page.getByRole('link', { name: 'Spoed en contact' })).toBeVisible();
        gaps = { gaps: [] };
        await page.getByRole('button', { name: 'Opnieuw proberen' }).click();
        await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    });
}

for (const [state, answer, title] of [
    ['the app fails', [500, {}], 'Hier liep iets mis'],
    ['there is no connection', 'no connection', 'Er ging iets mis'],
]) {
    test(`the keyboard alone leads from the page that shows when ${state} to SOS and contact and to Start`, async ({ page }) => {
        let gaps = answer;
        await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => gaps });
        await page.goto('/app/');
        await expect(heading(page, title)).toBeFocused();

        await tabTo(page, page.getByRole('link', { name: 'Spoed en contact' }));
        await page.keyboard.press('Enter');
        await expect(heading(page, 'Spoed en contact')).toBeFocused();
        await page.goBack();
        await expect(heading(page, title)).toBeFocused();
        gaps = { gaps: [] };
        await tabTo(page, page.getByRole('button', { name: 'Opnieuw proberen' }));
        await page.keyboard.press('Enter');

        await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    });
}

test('the keyboard alone leads from a page that does not exist to Start', async ({ page }) => {
    await mockApi(page, startAnswers());
    await page.goto('/app/#/unknown');
    await expect(heading(page, 'Pagina niet gevonden')).toBeVisible();

    await tabTo(page, page.getByRole('link', { name: 'Naar Start' }));
    await page.keyboard.press('Enter');

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
});

// A page that shows before the app knows who is logged in would fetch its data twice.
test('"Try again" shows the page once the app is ready, which then fetches its data once', async ({ page }) => {
    let gaps = [500, {}];
    const calls = await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => gaps });
    const fetched = () => calls.filter(({ key }) => key === 'GET /staffing-gaps').length;
    await page.goto('/app/');
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    expect(fetched()).toBe(1);

    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();
    await expect.poll(() => calls.filter(({ key }) => key === 'GET /me').length).toBe(2);
    await expect.poll(fetched).toBe(2);
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    gaps = { gaps: [] };
    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    expect(fetched()).toBe(3);
});

for (const [state, hash, more] of [
    ['a page that is not there yet', '#/calendar', {}],
    ['a page that does not exist', '#/unknown', {}],
    ['a failure of the app', '#/', { 'GET /staffing-gaps': [500, {}] }],
    ['no connection', '#/', { 'GET /staffing-gaps': 'no connection' }],
]) {
    test(`a walker who is logged in finds 112 under SOS and contact alone, not on the page for ${state}`, async ({ page }) => {
        await mockApi(page, { ...startAnswers(), ...more });

        await page.goto(`/app/${hash}`);

        await expect(page.getByRole('link', { name: 'Spoed en contact' })).toBeVisible();
        await expect(page.locator('a[href^="tel:"]')).toHaveCount(0);
        await expect(page.locator('body')).not.toContainText('112');
    });
}

test('a failure to read who is logged in is not taken for a visitor', async ({ page }) => {
    await mockApi(page, { ...startAnswers(), 'GET /me': [500, {}] });

    await page.goto('/app/');

    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    await expect(page.getByLabel('Wachtwoord', { exact: true })).toHaveCount(0);
});

// The pages that are under construction, the handbook on purpose.
const LATER = /^#\/(calendar|my-rounds|handbook|rounds\/.+|report\/.+)$/;

// Every page about the account and help, with the element that draws it. The mails link to "#/welcome/<secret>" and to
// "#/account/notifications"; "#/welcome" is where an invitation ends, for a member who just logged in.
const BUILT = [
    ['#/account', 'bp-account'],
    ['#/account/details', 'bp-details'],
    ['#/account/details/password', 'bp-new-password'],
    ['#/account/details/download', 'bp-download'],
    ['#/account/notifications', 'bp-notifications'],
    ['#/account/display', 'bp-display'],
    ['#/account/language', 'bp-language'],
    ['#/account/integrations', 'bp-integrations'],
    ['#/account/integrations/new', 'bp-new-integration'],
    ['#/account/integrations/0193b000-0000-7000-8000-000000000001/revoke', 'bp-revoke-integration'],
    ['#/account/activity', 'bp-activity'],
    ['#/account/install-app', 'bp-install-app'],
    ['#/help', 'bp-help'],
    ['#/welcome/0123456789abcdef', 'bp-welcome'],
    ['#/welcome', 'bp-set-password'],
];

for (const [hash, element] of BUILT) {
    test(`a link to ${hash} opens a built page`, async ({ page }) => {
        await mockApi(page, startAnswers({ me: { ...MARY, recentlyAuthenticated: hash === '#/welcome' } }));

        await page.goto(`/app/${hash}`);

        await expect(page.locator(element)).toBeVisible();
    });
}

test('no link of the app leads to a page it does not know, or to an unexpected one under construction', async ({ page }) => {
    await mockApi(page, startAnswers({
        upcoming: [round('2099-11-19T19:00:00Z', ['Mary']), round('2099-11-20T19:00:00Z', ['Mary'])],
        toReport: [round('2026-11-12T19:00:00Z', ['Mary'])],
        gaps: [gap('2099-11-18T19:00:00Z', ['Peter'])],
    }));
    await page.goto('/app/');
    await expect(page.getByRole('article')).toBeVisible();
    const toVisit = ['#/', '#/rounds/new', '#/unknown'];
    const visited = new Set();

    while (toVisit.length > 0) {
        const hash = toVisit.pop();
        visited.add(hash);
        await page.evaluate((address) => { location.hash = address; }, hash);
        await expect(page.locator('h1')).toBeVisible();
        if (hash !== '#/unknown') {
            await expect(heading(page, 'Pagina niet gevonden'), hash).toHaveCount(0);
        }
        const links = await page.locator('a[href^="#"]').evaluateAll((found) => found.map((link) => link.getAttribute('href')));
        toVisit.push(...links.filter((link) => !visited.has(link) && !toVisit.includes(link)));
    }

    expect([...visited]).toEqual(expect.arrayContaining([
        '#/calendar', '#/my-rounds', '#/account', '#/account/details', '#/account/details/password',
        '#/account/details/download', '#/account/notifications', '#/account/display', '#/account/language',
        '#/account/integrations', '#/account/integrations/new', '#/account/activity', '#/account/install-app', '#/help',
        '#/handbook',
    ]));
    const ofThisPart = [...visited].filter((hash) => !LATER.test(hash) && !['#/', '#/unknown'].includes(hash));
    expect(BUILT.map(([hash]) => hash)).toEqual(expect.arrayContaining(ofThisPart));
});

test('the initials lead to the account', async ({ page }) => {
    await mockApi(page, startAnswers({ me: { ...MARY, displayName: 'Mary van Vermeer' } }));

    await page.goto('/app/');

    await expect(page.getByRole('link', { name: 'Mijn account, MV' })).toHaveAttribute('href', '#/account');
});
