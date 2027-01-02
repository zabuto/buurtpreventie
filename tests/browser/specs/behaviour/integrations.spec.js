import { integration } from '../../support/integrations.js';
import { MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, hold, mockApi, notice, tabTo, test } from '../../support/test.js';

const TABLET = integration(1);
const SCRIPT = integration(2, { name: 'Weekly script', scopes: ['read', 'write'], lastUsedAt: null });
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Koppelingen', exact: true });
const active = (page) => page.getByRole('region', { name: 'Actief' }).getByRole('listitem');
const expired = (page) => page.getByRole('region', { name: 'Verlopen' }).getByRole('listitem');
const revoke = (page, name) => page.getByRole('link', { name: `Intrekken, ${name}` });
const question = (page) => page.getByRole('heading', { level: 1, name: 'Koppeling intrekken?', exact: true });
const confirm = (page) => page.getByRole('button', { name: 'Intrekken', exact: true });
const lists = (calls) => calls.filter(({ key }) => key === 'GET /me/tokens').length;
const revoked = (calls) => calls.filter(({ key }) => key.startsWith('DELETE')).map(({ key }) => key);

/** The page on Monday 16 November 2026, 19:00. `tokens` is the answer of the API, or a function that gives it. */
async function openIntegrations(page, tokens, answers = {}) {
    await page.clock.setFixedTime(MONDAY_EVENING);
    const calls = await mockApi(page, { ...startAnswers(), 'GET /me/tokens': tokens, ...answers });
    await page.goto('/app/#/account/integrations');

    return calls;
}

test('the page says what an integration is and that a new one takes a code', async ({ page }) => {
    await openIntegrations(page, { tokens: [TABLET] });

    await expect(heading(page)).toBeVisible();
    await expect(page.getByText('Een koppeling geeft een ander programma, zoals een AI-app, toegang tot alle rondes. Jij kiest: alleen lezen, of ook wijzigen.')).toBeVisible();
    await expect(page.getByText('Elke koppeling heeft een geheime code. Geef die aan niemand.')).toBeVisible();
    await expect(page.getByText('Je bevestigt eerst met een code per mail. Een koppeling werkt hooguit een jaar.')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Nieuwe koppeling maken' })).toHaveAttribute('href', '#/account/integrations/new');
});

for (const [state, more, line] of [
    ['used yesterday', {}, 'Alleen lezen · verloopt 3 januari 2027 · laatst gebruikt gisteren'],
    ['used today', { lastUsedAt: '2026-11-16T00:10:00+01:00' }, 'Alleen lezen · verloopt 3 januari 2027 · laatst gebruikt vandaag'],
    ['used two days ago', { lastUsedAt: '2026-11-14T23:50:00+01:00' }, 'Alleen lezen · verloopt 3 januari 2027 · laatst gebruikt op 14 november 2026'],
    ['never used', { lastUsedAt: null }, 'Alleen lezen · verloopt 3 januari 2027 · nog niet gebruikt'],
    ['that may change too', { scopes: ['write', 'read'] }, 'Lezen en wijzigen · verloopt 3 januari 2027 · laatst gebruikt gisteren'],
    ['that may manage too', { scopes: ['read', 'write', 'admin'] }, 'Lezen, wijzigen en beheren · verloopt 3 januari 2027 · laatst gebruikt gisteren'],
]) {
    test(`an integration ${state} says so`, async ({ page }) => {
        await openIntegrations(page, { tokens: [{ ...TABLET, ...more }] });

        await expect(active(page).getByRole('paragraph')).toHaveText(['Claude on tablet', line]);
    });
}

// Yesterday is a day on the calendar: on 25 October 2026, when the clock goes back, a day has 25 hours.
test('an integration used late on the day before a day of 25 hours was used yesterday', async ({ page }) => {
    await openIntegrations(page, { tokens: [{ ...TABLET, lastUsedAt: '2026-10-24T12:00:00+02:00' }] });
    await page.clock.setFixedTime('2026-10-25T22:30:00Z');
    await page.reload();

    await expect(active(page)).toContainText('laatst gebruikt gisteren');
});

test('an integration that expired stands apart, with the day it stopped', async ({ page }) => {
    await openIntegrations(page, { tokens: [TABLET, { ...SCRIPT, expiresAt: '2026-11-16T19:00:00+01:00' }] });

    await expect(active(page)).toHaveCount(1);
    await expect(expired(page).getByRole('paragraph')).toHaveText(['Weekly script', 'Lezen en wijzigen · verlopen op 16 november 2026']);
});

for (const [who, tokens] of [['with an integration', [TABLET]], ['without one', []]]) {
    test(`a member ${who} reads that the admin switched integrations off, before starting a new one`, async ({ page }) => {
        await openIntegrations(page, { tokens, apiAccess: false });

        await expect(page.getByText('De beheerder heeft koppelingen uitgezet. Ze werken nu niet, en je kunt geen nieuwe maken.')).toBeVisible();

        await expect(page.getByRole('link', { name: 'Nieuwe koppeling maken' })).toHaveCount(0);
        await expect(page.getByText('Je bevestigt eerst met een code per mail.')).toHaveCount(0);
        await expect(page.getByRole('link', { name: 'Intrekken, Claude on tablet' })).toHaveCount(tokens.length);
    });
}

test('a member without an integration reads that', async ({ page }) => {
    await openIntegrations(page, { tokens: [] });

    await expect(page.getByText('Je hebt geen koppelingen.')).toBeVisible();
    await expect(page.getByRole('region')).toHaveCount(0);
});

test('a name with the marks of HTML stays text', async ({ page }) => {
    await openIntegrations(page, { tokens: [{ ...TABLET, name: '<img src="x"> & <b>1</b>' }] });

    await expect(active(page)).toContainText('<img src="x"> & <b>1</b>');
    await expect(page.getByRole('main').locator('img, b')).toHaveCount(0);
});

/** The page that asks whether to revoke an integration, after a tap in the list. */
async function openQuestion(page, name, tokens, answers) {
    const calls = await openIntegrations(page, tokens, answers);
    await revoke(page, name).click();
    await expect(confirm(page)).toBeVisible();

    return calls;
}

test('"Revoke" in the list asks first, on a page without tabs that names the integration', async ({ page }) => {
    const calls = await openQuestion(page, 'Weekly script', { tokens: [TABLET, SCRIPT] });

    await expect(question(page)).toBeFocused();
    await expect(page).toHaveTitle('Koppeling intrekken? - Neighbourhood Watch Example');
    await expect(page.getByText('De koppeling Weekly script werkt daarna niet meer. Je kunt dit niet terugdraaien.')).toBeVisible();
    await expect(page.getByRole('main').locator('strong')).toHaveText('Weekly script');
    await expect(page.getByRole('navigation')).toHaveCount(0);
    expect(revoked(calls)).toEqual([]);
});

test('"Cancel" returns to the list and revokes nothing', async ({ page }) => {
    const calls = await openQuestion(page, 'Weekly script', { tokens: [TABLET, SCRIPT] });

    await page.getByRole('link', { name: 'Annuleren' }).click();

    await expect(heading(page)).toBeFocused();
    await expect(active(page)).toHaveCount(2);
    expect(revoked(calls)).toEqual([]);
});

test('an integration revoked after the member moved on is told on the page they went to', async ({ page }) => {
    await openQuestion(page, 'Weekly script', { tokens: [TABLET, SCRIPT] }, { [`DELETE /me/tokens/${SCRIPT.id}`]: [204] });
    const release = await hold(page, `**/me/tokens/${SCRIPT.id}`);
    await confirm(page).click();
    await page.getByRole('link', { name: 'Annuleren' }).click();
    await page.getByRole('link', { name: 'Start' }).click();
    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();

    release();

    await expect(notice(page)).toHaveText('De koppeling Weekly script is ingetrokken.');
    await expect(page.getByRole('region', { name: 'Loopmaatje nodig' })).toBeVisible();
    await expect(page).toHaveURL(/#\/$/);
});

test('revoking takes one integration away, once, and leads to the list, which says so', async ({ page }) => {
    let tokens = [TABLET, SCRIPT];
    const calls = await openQuestion(page, 'Weekly script', () => ({ tokens }), {
        [`DELETE /me/tokens/${SCRIPT.id}`]: () => { tokens = [TABLET]; return [204]; },
    });

    await clickTwice(page, confirm(page));

    await expect(notice(page)).toHaveText('De koppeling Weekly script is ingetrokken.');
    await expect(active(page)).toHaveCount(1);
    await expect(active(page)).toContainText('Claude on tablet');
    await expect(heading(page)).toBeFocused();
    expect(revoked(calls)).toEqual([`DELETE /me/tokens/${SCRIPT.id}`]);
});

for (const [state, expiresAt, apiAccess] of [
    ['that expired', '2026-11-01T00:00:00+01:00', true],
    ['while the admin has integrations switched off', TABLET.expiresAt, false],
]) {
    test(`an integration ${state} can be revoked`, async ({ page }) => {
        let tokens = [{ ...TABLET, expiresAt }];
        const calls = await openQuestion(page, 'Claude on tablet', () => ({ tokens, apiAccess }), {
            [`DELETE /me/tokens/${TABLET.id}`]: () => { tokens = []; return [204]; },
        });

        await confirm(page).click();

        await expect(page.getByText('Je hebt geen koppelingen.')).toBeVisible();
        expect(revoked(calls)).toEqual([`DELETE /me/tokens/${TABLET.id}`]);
    });
}

// The focus is on the heading already, so a screen reader tells this only when it is a status.
test('a screen reader hears that the integrations are on their way, and then that there are none', async ({ page }) => {
    let release;
    const answer = new Promise((resolve) => { release = () => resolve({ tokens: [] }); });
    await openIntegrations(page, () => answer);
    const outcome = page.getByRole('status').filter({ hasText: 'koppelingen' });
    await expect(outcome).toHaveText('Even geduld, je koppelingen komen eraan.');
    await outcome.evaluate((element) => { element.dataset.isFirst = 'yes'; });

    release();

    await expect(page.locator('[data-is-first]')).toHaveText('Je hebt geen koppelingen.');
});

test('without an expired integration there is no block for them', async ({ page }) => {
    await openIntegrations(page, { tokens: [TABLET] });

    await expect(page.getByRole('region', { name: 'Actief' })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Verlopen' })).toHaveCount(0);
});

test('an integration is revoked with the keyboard alone', async ({ page }) => {
    let tokens = [TABLET];
    await openIntegrations(page, () => ({ tokens }), {
        [`DELETE /me/tokens/${TABLET.id}`]: () => { tokens = []; return [204]; },
    });
    await expect(active(page)).toHaveCount(1);

    await tabTo(page, revoke(page, 'Claude on tablet'));
    await page.keyboard.press('Enter');
    await expect(question(page)).toBeFocused();
    await tabTo(page, confirm(page));
    await page.keyboard.press('Enter');

    await expect(page.getByText('Je hebt geen koppelingen.')).toBeVisible();
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. De koppeling Claude on tablet werkt nog. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. De koppeling Claude on tablet werkt nog. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the question stays when ${state} while revoking, and works after that`, async ({ page }) => {
        let next = answer;
        const calls = await openQuestion(page, 'Claude on tablet', { tokens: [TABLET] }, { [`DELETE /me/tokens/${TABLET.id}`]: () => next });

        await confirm(page).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(question(page)).toBeVisible();
        next = [204];
        await confirm(page).click();
        await expect(notice(page)).toHaveText('De koppeling Claude on tablet is ingetrokken.');
        await expect(page.getByRole('alert')).toHaveCount(0);
        expect(revoked(calls)).toHaveLength(2);
    });
}

test('an integration that another device revoked first is told to be gone, without a button', async ({ page }) => {
    await openQuestion(page, 'Claude on tablet', { tokens: [TABLET] }, {
        [`DELETE /me/tokens/${TABLET.id}`]: refused('not_found', { title: 'Dit bestaat niet.' }, 404),
    });

    await confirm(page).click();

    await expect(page.getByRole('status').filter({ hasText: 'Deze koppeling is er niet meer.' })).toBeVisible();
    await expect(confirm(page)).toHaveCount(0);
    await expect(question(page)).toBeFocused();
});

test('the address of an integration the member does not have offers nothing to revoke', async ({ page }) => {
    await mockApi(page, startAnswers());

    await page.goto(`/app/#/account/integrations/${TABLET.id}/revoke`);

    await expect(page.getByText('Deze koppeling is er niet meer.')).toBeVisible();
    await expect(confirm(page)).toHaveCount(0);
});

// A button for the one that is gone from the address would revoke another integration than the question names.
test('an address that changes to another integration asks about that one, and revokes only that one', async ({ page }) => {
    let answer = { tokens: [TABLET, SCRIPT] };
    const calls = await openQuestion(page, 'Claude on tablet', () => answer, { [`DELETE /me/tokens/${SCRIPT.id}`]: [204] });
    let arrive;
    answer = new Promise((resolve) => { arrive = resolve; });

    await page.evaluate((id) => { location.hash = `#/account/integrations/${id}/revoke`; }, SCRIPT.id);

    await expect(page.getByText('Claude on tablet')).toHaveCount(0);
    await expect(confirm(page)).toHaveCount(0);
    arrive({ tokens: [TABLET, SCRIPT] });
    await expect(page.getByRole('main').locator('strong')).toHaveText('Weekly script');
    await confirm(page).click();
    await expect(notice(page)).toHaveText('De koppeling Weekly script is ingetrokken.');
    expect(revoked(calls)).toEqual([`DELETE /me/tokens/${SCRIPT.id}`]);
});

test('a late answer for the previous address does not change which integration the page asks about', async ({ page }) => {
    let answer = { tokens: [TABLET, SCRIPT] };
    const calls = await openQuestion(page, 'Claude on tablet', () => answer);
    const before = lists(calls);
    let arriveLate;
    answer = new Promise((resolve) => { arriveLate = resolve; });
    await page.evaluate((id) => { location.hash = `#/account/integrations/${id}/revoke`; }, SCRIPT.id);
    await expect.poll(() => lists(calls)).toBe(before + 1);
    answer = { tokens: [TABLET, SCRIPT] };
    await page.evaluate((id) => { location.hash = `#/account/integrations/${id}/revoke`; }, TABLET.id);
    await expect(page.getByRole('main').locator('strong')).toHaveText('Claude on tablet');
    const answered = page.waitForResponse('**/api/v1/me/tokens');

    arriveLate({ tokens: [] });

    await answered;
    await expect(page.getByRole('main').locator('strong')).toHaveText('Claude on tablet');
    await expect(confirm(page)).toBeVisible();
});

test('the page that asks whether to revoke fetches the list once', async ({ page }) => {
    const calls = await mockApi(page, { ...startAnswers(), 'GET /me/tokens': { tokens: [TABLET] } });

    await page.goto(`/app/#/account/integrations/${TABLET.id}/revoke`);

    await expect(confirm(page)).toBeVisible();
    expect(lists(calls)).toBe(1);
});

for (const [state, answer, title] of [
    ['a failure of the app', [500, {}], 'Hier liep iets mis'],
    ['a lost connection', 'no connection', 'Er ging iets mis'],
]) {
    test(`"Try again" shows the list after ${state} while fetching it`, async ({ page }) => {
        let next = answer;
        await openIntegrations(page, () => next);
        await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
        next = { tokens: [TABLET] };

        await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

        await expect(active(page)).toHaveCount(1);
    });
}

for (const [moment, answers] of [
    ['fetching the list', { 'GET /me/tokens': refused('unauthorized') }],
    ['revoking', { [`DELETE /me/tokens/${TABLET.id}`]: refused('unauthorized') }],
]) {
    test(`a session that ended while ${moment} asks to log in`, async ({ page }) => {
        await openIntegrations(page, { tokens: [TABLET] }, answers);

        if (moment === 'revoking') {
            await revoke(page, 'Claude on tablet').click();
            await confirm(page).click();
        }

        await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
    });
}

test('the list is fetched anew for a member who returns to the app after more than a minute', async ({ page }) => {
    let tokens = [TABLET];
    const calls = await openIntegrations(page, () => ({ tokens }));
    await expect(active(page)).toHaveCount(1);
    tokens = [TABLET, SCRIPT];
    await page.clock.setFixedTime('2026-11-16T18:01:01Z');

    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(active(page)).toHaveCount(2);
    expect(lists(calls)).toBe(2);
});
