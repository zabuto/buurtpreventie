import { inviteWalker, PASSWORD } from '../../support/backend.js';
import { MARY as MARY_LATER, startAnswers } from '../../support/rounds.js';
import { CONFIG, clickTwice, expect, mockApi, tabTo, test } from '../../support/test.js';

const SECRET = 'bpi_0123456789abcdef';
const NO_SESSION = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
const ENDED = [401, {
    type: 'urn:buurtpreventie:problem:invitation_ended',
    title: 'Deze uitnodiging werkt niet meer. Vraag een inlogcode aan, of vraag de beheerder om een nieuwe uitnodiging.',
}];
/** Mary, just logged in with the invitation. */
const MARY = { ...MARY_LATER, recentlyAuthenticated: true };
const PETER = { ...MARY_LATER, id: '0193a000-0000-7000-8000-000000000002', email: 'peter@example.org', name: 'Peter Example', displayName: 'Peter' };

const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const logIn = (page) => page.getByRole('button', { name: 'Inloggen' });
const switchMember = (page) => page.getByRole('button', { name: 'Uitloggen en uitnodiging gebruiken' });
const start = (page) => page.getByRole('region', { name: 'Loopmaatje nodig' });
const accepted = (calls) => calls.filter(({ key }) => key === 'POST /auth/invitation').map(({ body }) => body);

/** An API that knows `member` from the start, and Mary once the invitation is accepted. */
async function mockInvitation(page, { member = null, ...answers } = {}) {
    let current = member;

    return mockApi(page, {
        ...startAnswers(),
        'GET /me': () => current || NO_SESSION,
        'POST /auth/invitation': () => { current = MARY; return [204]; },
        ...answers,
    });
}

async function openInvitation(page, answers) {
    const calls = await mockInvitation(page, answers);
    await page.goto(`/app/#/welcome/${SECRET}`);
    await expect(heading(page, 'Welkom')).toBeVisible();

    return calls;
}

/** What the device keeps of the visit, and what the address shows. */
function traces(page) {
    return page.evaluate(() => JSON.stringify([location.href, document.title, { ...localStorage }, { ...sessionStorage }, history.state]));
}

test('an invitation leads to the welcome text, how the invitation works and where the way to install the app is', async ({ page }) => {
    await openInvitation(page, { 'GET /config': { ...CONFIG, welcomeText: [{ language: 'nl', text: 'Fijn dat je mee gaat lopen.' }] } });

    const main = page.getByRole('main');
    await expect(main.getByText('Fijn dat je mee gaat lopen.')).toBeVisible();
    await expect(main.getByText('Deze uitnodiging werkt één keer en twee dagen lang. Later log je in met een code per mail, of met een wachtwoord als je dat instelt.')).toBeVisible();
    await expect(main.getByText('Tip: je kunt deze app op het beginscherm van je telefoon zetten. Hoe dat werkt, lees je na het inloggen bij Mijn account.')).toBeVisible();
    await expect(main.getByRole('button')).toHaveText(['Inloggen']);
    await expect(page).toHaveTitle('Welkom - Neighbourhood Watch Example');
});

test('the welcome text is plain text, with a paragraph after an empty line and the language of each paragraph', async ({ page }) => {
    await openInvitation(page, {
        'GET /config': {
            ...CONFIG,
            welcomeText: [
                { language: 'nl', text: 'Welkom <img src="x"> & <b>hallo</b>.\nBel 099 123 45 67.\n\nTot snel op https://example.org/.' },
                { language: 'en', text: 'See you soon.' },
            ],
        },
    });

    const paragraphs = page.getByRole('main').locator('p[lang]');
    await expect(paragraphs).toHaveText([
        'Welkom <img src="x"> & <b>hallo</b>.\nBel 099 123 45 67.', 'Tot snel op https://example.org/.', 'See you soon.',
    ]);
    expect(await paragraphs.evaluateAll((found) => found.map(({ lang }) => lang))).toEqual(['nl', 'nl', 'en']);
    await expect(page.getByRole('main').locator('img, b, a')).toHaveCount(0);
});

test('the pages behind an invitation have no link to the privacy statement', async ({ page }) => {
    await openInvitation(page, { 'GET /config': { ...CONFIG, privacyUrl: 'https://example.org/privacy' } });
    const link = page.getByRole('link', { name: /Privacyverklaring/ });
    await expect(link).toHaveCount(0);

    await logIn(page).click();

    await expect(heading(page, 'Je bent ingelogd.')).toBeVisible();
    await expect(link).toHaveCount(0);
});

test('the secret of an invitation leaves the phone only with the button, once, and then leaves the address', async ({ page }) => {
    const sent = [];
    page.on('request', (request) => sent.push(`${request.url()} ${JSON.stringify(request.headers())} ${request.postData()}`));
    const withSecret = () => sent.filter((request) => request.includes(SECRET)).length;
    const calls = await openInvitation(page);
    await page.reload();
    await expect(heading(page, 'Welkom')).toBeVisible();
    expect(withSecret()).toBe(0);

    await clickTwice(page, logIn(page));

    await expect(heading(page, 'Je bent ingelogd.')).toBeFocused();
    expect(accepted(calls)).toEqual([{ secret: SECRET, rememberMe: true }]);
    expect(withSecret()).toBe(1);
    expect(await traces(page)).not.toContain(SECRET);
    await page.getByRole('link', { name: 'Nu niet, ga naar de app' }).click();
    await expect(start(page)).toBeVisible();
    await page.goBack();
    await expect(heading(page, 'Je bent ingelogd.')).toBeVisible();
    expect(await traces(page)).not.toContain(SECRET);
});

// In between, the app would show the login page or Start, and the heading of that page would take the focus.
test('a login with an invitation shows no other page on the way', async ({ page }) => {
    const calls = await openInvitation(page);
    await page.evaluate(() => {
        window.titles = [];
        new MutationObserver(() => window.titles.push(document.title)).observe(document.head, { childList: true, subtree: true, characterData: true });
    });

    await logIn(page).click();

    await expect(heading(page, 'Je bent ingelogd.')).toBeVisible();
    expect(await page.evaluate(() => window.titles)).toEqual(['Wil je een wachtwoord? - Neighbourhood Watch Example']);
    expect(calls.map(({ key }) => key)).not.toContain('GET /staffing-gaps');
});

test('an invitation that ended leads to the login page, which says so', async ({ page }) => {
    await openInvitation(page, { 'POST /auth/invitation': ENDED });

    await logIn(page).click();

    await expect(heading(page, 'Inloggen')).toBeFocused();
    await expect(page.getByText(ENDED[1].title)).toBeVisible();
    await expect(page.getByRole('button', { name: 'Stuur me een code per mail' })).toBeVisible();
    expect(await traces(page)).not.toContain(SECRET);
});

test('the login page is silent about an ended invitation after the next login', async ({ page }) => {
    let member = null;
    await openInvitation(page, {
        'GET /me': () => member || NO_SESSION,
        'POST /auth/invitation': ENDED,
        'POST /auth/login': () => { member = MARY; return [204]; },
        'POST /auth/logout': () => { member = null; return [204]; },
    });
    await logIn(page).click();
    await page.getByLabel('E-mailadres').fill('mary@example.org');
    await page.getByLabel('Wachtwoord', { exact: true }).fill(PASSWORD);
    await logIn(page).click();
    await expect(start(page)).toBeVisible();

    await page.getByRole('link', { name: /Mijn account/ }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();

    await expect(heading(page, 'Inloggen')).toBeVisible();
    await expect(page.getByText(ENDED[1].title)).toHaveCount(0);
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
    ['there were too many tries', [429, {}, { 'Retry-After': '900' }], 'Je hebt het te vaak geprobeerd. Wacht tot 19:15 en probeer het opnieuw.'],
]) {
    test(`an invitation stays usable when ${state}`, async ({ page }) => {
        await page.clock.setFixedTime('2026-11-16T18:00:00Z');
        let member = null;
        let invitation = () => answer;
        const calls = await openInvitation(page, { 'GET /me': () => member || NO_SESSION, 'POST /auth/invitation': () => invitation() });

        await logIn(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(heading(page, 'Welkom')).toBeVisible();
        invitation = () => { member = MARY; return [204]; };
        await logIn(page).click();
        await expect(heading(page, 'Je bent ingelogd.')).toBeVisible();
        expect(accepted(calls)).toHaveLength(2);
    });
}

test('a login that worked while the app then failed goes on with "Try again"', async ({ page }) => {
    let isDown = false;
    let member = null;
    const calls = await openInvitation(page, {
        'GET /me': () => (isDown ? [500, {}] : member || NO_SESSION),
        'POST /auth/invitation': () => { isDown = true; member = MARY; return [204]; },
    });
    await logIn(page).click();
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    expect(await traces(page)).not.toContain(SECRET);
    isDown = false;

    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

    await expect(heading(page, 'Je bent ingelogd.')).toBeVisible();
    expect(accepted(calls)).toHaveLength(1);
});

test('an invitation tells who is logged in, and logs in the new member with the button that says so', async ({ page }) => {
    const calls = await openInvitation(page, { member: PETER });
    await expect(page.getByRole('navigation')).toHaveCount(0);
    await expect(page.getByText(`Je bent al ingelogd als ${PETER.displayName} (peter@example.org).`)).toBeVisible();
    await expect(logIn(page)).toHaveCount(0);

    await tabTo(page, switchMember(page));
    await page.keyboard.press('Enter');

    await expect(page.getByLabel('E-mailadres')).toHaveValue('mary@example.org');
    expect(accepted(calls)).toHaveLength(1);
});

test('a member who does not use the invitation goes to Start and stays logged in', async ({ page }) => {
    const calls = await openInvitation(page, { member: PETER });

    await page.getByRole('link', { name: 'Nu niet, ga naar de app' }).click();

    await expect(start(page)).toBeVisible();
    await expect(page.getByRole('link', { name: /Mijn account/ })).toBeVisible();
    expect(accepted(calls)).toEqual([]);
});

test('nothing of the member before is left when the app fails after a login with an invitation', async ({ page }) => {
    let me = PETER;
    await openInvitation(page, {
        'GET /me': () => me,
        'POST /auth/invitation': () => { me = [500, {}]; return [204]; },
    });
    await switchMember(page).click();
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();

    await page.goto('/app/#/account/details');

    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    await expect(page.getByText('peter@example.org')).toHaveCount(0);
    me = MARY;
    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();
    await expect(page.getByRole('main')).toContainText('mary@example.org');
});

test('an ended invitation leads a member who is logged in to Start', async ({ page }) => {
    await openInvitation(page, { member: PETER, 'POST /auth/invitation': ENDED });

    await switchMember(page).click();

    await expect(start(page)).toBeVisible();
    expect(await traces(page)).not.toContain(SECRET);
});

test('Start does not tell how to put the app on the home screen', async ({ page }) => {
    await mockApi(page, startAnswers());

    await page.goto('/app/');

    await expect(start(page)).toBeVisible();
    await expect(page.locator('body')).not.toContainText('beginscherm');
});

test('a new walker goes from the invitation to Start with the keyboard, with a password that is hard to guess', async ({ page }) => {
    const walker = await inviteWalker('Mary');
    const password = page.getByLabel('Nieuw wachtwoord');
    await page.goto(`/app/#/welcome/${walker.secret}`);
    await expect(page.getByRole('main').getByText('Welkom bij de buurtpreventie.')).toBeVisible();

    await tabTo(page, logIn(page));
    await page.keyboard.press('Enter');
    await expect(heading(page, 'Je bent ingelogd.')).toBeFocused();
    await expect(page.getByLabel('E-mailadres')).toHaveValue(walker.email);
    await tabTo(page, password);
    await page.keyboard.type('ditwachtwoordisgeheim');
    await page.keyboard.press('Enter');
    await expect(password).toHaveAccessibleDescription(/^Dit wachtwoord is te makkelijk te raden\. Kies andere woorden\./);
    await expect(password).toBeFocused();
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type(PASSWORD);
    await page.keyboard.press('Enter');

    await expect(heading(page, new RegExp(walker.displayName))).toBeFocused();
    await expect(page.getByRole('status')).toHaveText('Je wachtwoord is opgeslagen.');
});

test('a new walker can use the app without a password, and the invitation works once', async ({ page }) => {
    const walker = await inviteWalker('Mary');
    await page.goto(`/app/#/welcome/${walker.secret}`);
    await logIn(page).click();

    await page.getByRole('link', { name: 'Nu niet, ga naar de app' }).click();

    await expect(heading(page, new RegExp(walker.displayName))).toBeVisible();
    await page.getByRole('link', { name: /Mijn account/ }).click();
    await page.getByRole('button', { name: 'Uitloggen' }).click();
    await expect(heading(page, 'Inloggen')).toBeVisible();
    await page.goto(`/app/#/welcome/${walker.secret}`);
    await logIn(page).click();
    await expect(page.getByText('Deze uitnodiging werkt niet meer. Vraag een inlogcode aan, of vraag de beheerder om een nieuwe uitnodiging.')).toBeVisible();
});
