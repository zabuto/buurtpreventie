import { integration } from '../../support/integrations.js';
import { MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, mockApi, test } from '../../support/test.js';

const TABLET = integration(1);
const SCRIPT = integration(2, { name: 'Weekly script', scopes: ['read', 'write'], lastUsedAt: null });
const refused = (code, more = {}, status = 401) => [status, { type: `urn:buurtpreventie:problem:${code}`, ...more }];

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Koppelingen', exact: true });
const active = (page) => page.getByRole('region', { name: 'Actief' }).getByRole('listitem');
const expired = (page) => page.getByRole('region', { name: 'Verlopen' }).getByRole('listitem');
const revoke = (page, name) => page.getByRole('button', { name: `Intrekken, ${name}` });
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

test('revoking takes one integration away, says so and moves the focus to the heading', async ({ page }) => {
    let tokens = [TABLET, SCRIPT];
    const calls = await openIntegrations(page, () => ({ tokens }), {
        [`DELETE /me/tokens/${SCRIPT.id}`]: () => { tokens = [TABLET]; return [204]; },
    });
    await expect(active(page)).toHaveCount(2);

    await clickTwice(page, revoke(page, 'Weekly script'));

    await expect(page.getByRole('status')).toHaveText('De koppeling Weekly script is ingetrokken.');
    await expect(active(page)).toHaveCount(1);
    await expect(active(page)).toContainText('Claude on tablet');
    await expect(heading(page)).toBeFocused();
    expect(revoked(calls)).toEqual([`DELETE /me/tokens/${SCRIPT.id}`]);
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. De koppeling Claude on tablet werkt nog. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. De koppeling Claude on tablet werkt nog. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`an integration stays when ${state} while revoking it`, async ({ page }) => {
        let next = answer;
        const calls = await openIntegrations(page, { tokens: [TABLET] }, { [`DELETE /me/tokens/${TABLET.id}`]: () => next });

        await revoke(page, 'Claude on tablet').click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(active(page)).toHaveCount(1);
        next = [204];
        await revoke(page, 'Claude on tablet').click();
        await expect(page.getByRole('status')).toHaveText('De koppeling Claude on tablet is ingetrokken.');
        await expect(page.getByRole('alert')).toHaveCount(0);
        expect(revoked(calls)).toHaveLength(2);
    });
}

test('an integration the API does not know leaves the list, with the reason', async ({ page }) => {
    let tokens = [TABLET];
    await openIntegrations(page, () => ({ tokens }), {
        [`DELETE /me/tokens/${TABLET.id}`]: () => { tokens = []; return refused('not_found', { title: 'Dit bestaat niet of niet meer.' }, 404); },
    });

    await revoke(page, 'Claude on tablet').click();

    await expect(page.getByRole('alert')).toHaveText('Dit bestaat niet of niet meer.');
    await expect(page.getByText('Je hebt geen koppelingen.')).toBeVisible();
});

for (const [state, answer, title] of [
    ['the app fails', [500, {}], 'Hier liep iets mis'],
    ['there is no connection', 'no connection', 'Er ging iets mis'],
]) {
    test(`the page is one to try again when ${state} while fetching the list`, async ({ page }) => {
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
