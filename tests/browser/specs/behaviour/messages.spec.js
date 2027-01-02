import { expect, mockApi, test } from '../../support/test.js';
import { gap, MARY, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';

const joinButton = (page) => page.getByRole('button', { name: /Ik loop mee/ });
const problem = (page) => page.getByRole('alert');
const notice = (page) => page.getByRole('status');

/** Start with one round to join; `answers.signUp` is what the API says to it and may change during the test. */
async function openStart(page, answers, more = {}) {
    await page.clock.install({ time: MONDAY_EVENING });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await mockApi(page, {
        ...startAnswers({ gaps: [wanted] }),
        [`PUT /rounds/${wanted.id}/walkers/me`]: () => answers.signUp,
        [`DELETE /rounds/${wanted.id}/walkers/me`]: [204],
        ...more,
    });
    await page.goto('/app/');
    await expect(joinButton(page)).toBeVisible();
}

test('closing a message moves the focus to the heading of the page', async ({ page }) => {
    await openStart(page, { signUp: [500, {}] });
    await joinButton(page).click();

    await page.getByRole('button', { name: 'Melding sluiten' }).click();

    await expect(problem(page)).toHaveCount(0);
    await expect(page.getByRole('heading', { level: 1 })).toBeFocused();
});

test('a message about a failure goes when the walker opens another page', async ({ page }) => {
    await openStart(page, { signUp: [500, {}] });
    await joinButton(page).click();
    await expect(problem(page)).toBeVisible();

    await page.getByRole('link', { name: 'Kalender' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Kalender' })).toBeVisible();
    await expect(problem(page)).toHaveCount(0);
});

test('a second try that works takes the message about the first away', async ({ page }) => {
    const answers = { signUp: [500, {}] };
    await openStart(page, answers);
    await joinButton(page).click();
    await expect(problem(page)).toBeVisible();
    answers.signUp = [204];

    await joinButton(page).click();

    await expect(notice(page)).toContainText('Je loopt mee op');
    await expect(problem(page)).toHaveCount(0);
});

// A screen reader reads an alert when it appears, not when the same text is set another time.
test('the same failure is told anew after a second try', async ({ page }) => {
    await openStart(page, { signUp: [500, {}] });
    await joinButton(page).click();
    await problem(page).evaluate((element) => { element.dataset.isFirst = 'yes'; });

    await joinButton(page).click();

    await expect(page.locator('[data-is-first]')).toHaveCount(0);
    await expect(problem(page)).toContainText('Je loopt nog niet mee met de ronde.');
});

test('closing a notice brings the keyboard back to where it was', async ({ page }) => {
    await openStart(page, { signUp: [204] });
    await joinButton(page).click();
    await expect(notice(page)).toContainText('Je loopt mee op');
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();

    const close = page.getByRole('button', { name: 'Melding sluiten' });
    await close.focus();
    await page.keyboard.press('Enter');

    await expect(notice(page)).toHaveText('');
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
});

test('closing a notice with a tap leaves the page where it is', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 568 });
    await openStart(page, { signUp: [204] });
    await joinButton(page).click();
    await expect(notice(page)).toContainText('Je loopt mee op');
    const heading = page.getByRole('heading', { name: 'Loopmaatje nodig' });
    await expect(heading).toBeFocused();
    // click() scrolls to a button that still slides in from behind the tabs.
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    await page.evaluate(() => { document.querySelector('main').style.minHeight = '200vh'; window.scrollTo(0, 400); });

    await page.getByRole('button', { name: 'Melding sluiten' }).click();

    await expect(heading).toBeFocused();
    expect(await page.evaluate(() => window.scrollY)).toBe(400);
});

test('closing a notice moves the focus to the heading of the page when the place it came from is gone', async ({ page }) => {
    await openStart(page, { signUp: [204] });
    await joinButton(page).click();
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
    await page.getByRole('button', { name: 'Ongedaan maken' }).focus();
    await page.locator('#open-rounds').evaluate((heading) => heading.replaceWith(heading.cloneNode(true)));

    await page.getByRole('button', { name: 'Melding sluiten' }).click();

    await expect(page.getByRole('heading', { level: 1 })).toBeFocused();
});

test('a problem takes the place of a notice that says what was done before it', async ({ page }) => {
    const answers = { signUp: [204] };
    await openStart(page, answers);
    await joinButton(page).click();
    await page.getByRole('button', { name: 'Ongedaan maken' }).click();
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');
    answers.signUp = [500, {}];

    await joinButton(page).click();

    await expect(problem(page)).toContainText('Je loopt nog niet mee met de ronde.');
    await expect(notice(page)).toHaveText('');
});

// The list then still has the round as it was, so the notice is the only thing that tells what was done.
test('a list that cannot load after an "Undo" leaves the notice that the walker is off the round', async ({ page }) => {
    await openStart(page, { signUp: [204] });
    await joinButton(page).click();
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
    await page.route('**/me/rounds*', (route) => route.abort('internetdisconnected'));

    await page.getByRole('button', { name: 'Ongedaan maken' }).click();

    await expect(problem(page)).toContainText('Geen internet.');
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');
});

test('a failed "Undo" keeps the notice with the button, for a second try', async ({ page }) => {
    await openStart(page, { signUp: [204] });
    await page.route('**/walkers/me', (route) => (route.request().method() === 'DELETE' ? route.abort('internetdisconnected') : route.fallback()));
    await joinButton(page).click();

    await page.getByRole('button', { name: 'Ongedaan maken' }).click();

    await expect(problem(page)).toContainText('Je loopt nog mee met de ronde.');
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();
});

/** Mijn gegevens, with the notice of a first save. */
async function saveDetails(page) {
    await mockApi(page, { 'GET /me': MARY, 'PATCH /me': [204] });
    await page.goto('/app/#/account/details');
    await page.getByLabel('Telefoonnummer').fill('099 123 45 67');
    await page.getByRole('button', { name: /Opslaan/ }).click();
    await expect(notice(page)).toHaveText('Je gegevens zijn opgeslagen.');
}

test('a notice that the details were saved goes once the walker changes them', async ({ page }) => {
    await saveDetails(page);

    await page.getByLabel('Telefoonnummer').fill('099 765 43 21');

    await expect(notice(page)).toHaveText('');
});

// A screen reader reads a live region when it changes, not when the same text is set another time.
test('the same notice is told anew after a second save', async ({ page }) => {
    await saveDetails(page);
    await page.locator('.notice').evaluate((element) => { element.dataset.isFirst = 'yes'; });

    await page.getByRole('button', { name: /Opslaan/ }).click();

    await expect(page.locator('[data-is-first]')).toHaveCount(0);
    await expect(notice(page)).toHaveText('Je gegevens zijn opgeslagen.');
});

test('a walker who lost the role while the page was open reads why, and the button goes', async ({ page }) => {
    const refusal = { type: 'urn:buurtpreventie:problem:access_denied', title: 'Dit mag je niet doen.' };
    let member = MARY;
    await openStart(page, { signUp: [403, refusal] }, { 'GET /me': () => member });
    member = { ...MARY, roles: ['coordinator'] };

    await joinButton(page).click();

    await expect(problem(page)).toContainText('Dit mag je niet doen. Je loopt nog niet mee met de ronde.');
    await expect(joinButton(page)).toHaveCount(0);
});

// A firewall of the host refuses with a page of its own, which has no title for the walker.
for (const status of [403, 404]) {
    test(`a sign-up that something before the API refuses with ${status} says what still holds`, async ({ page }) => {
        await openStart(page, { signUp: [204] });
        await page.route('**/walkers/me', (route) => route.fulfill({ status, contentType: 'text/html', body: '<h1>Refused</h1>' }));

        await joinButton(page).click();

        await expect(problem(page)).toContainText('Je loopt nog niet mee met de ronde.');
        await expect(problem(page)).not.toContainText('undefined');
    });
}

test('a notice from before the end of a session does not come back after the login', async ({ page }) => {
    let member = MARY;
    await openStart(page, { signUp: [204] }, {
        'GET /me': () => member,
        'GET /me/rounds': () => (member === MARY ? { rounds: [] } : member),
        'POST /auth/login': () => { member = MARY; return [204]; },
    });
    await joinButton(page).click();
    await expect(notice(page)).toContainText('Je loopt mee op');
    // The focus moves once the lists are in. Lists that arrive after the clock moved count as fresh, and then Start asks nothing.
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
    member = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await page.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
    await page.getByRole('button', { name: 'Inloggen' }).click();

    await expect(joinButton(page)).toBeVisible();
    await expect(notice(page)).toHaveText('');
});
