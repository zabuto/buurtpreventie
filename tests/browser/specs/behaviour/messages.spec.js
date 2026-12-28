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

test('the end of an earlier notice leaves the one after it alone', async ({ page }) => {
    await openStart(page, { signUp: [204] });
    await joinButton(page).click();
    await page.getByRole('button', { name: 'Ongedaan maken' }).click();
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');

    await joinButton(page).click();
    await expect(notice(page)).toContainText('Je loopt mee op');
    await page.clock.fastForward('00:10');

    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();
});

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
