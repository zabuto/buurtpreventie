import { AS_IN_THE_DESIGN, changedTo, entry, NEXT_ROUND } from '../../support/activity.js';
import { createWalker } from '../../support/backend.js';
import { MARY, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { clickTwice, expect, hold, mockApi, notice, tabTo, test } from '../../support/test.js';

const heading = (page) => page.getByRole('heading', { level: 1, name: 'Mijn activiteit' });
const items = (page) => page.getByRole('main').getByRole('listitem');
const lines = (page) => items(page).locator('.lead');
const more = (page) => page.getByRole('button', { name: 'Meer laden' });
const first = (number) => Array.from({ length: number }, () => entry('api_token.created'));
const LAST_SHOWN = '1763208000-019a8b3c-0000-7000-8000-000000000001';
const pages = (second) => (request) => (new URL(request.url()).searchParams.get('before') === LAST_SHOWN
    ? second
    : { entries: first(50), next: LAST_SHOWN });

/** The page on Monday 16 November 2026, 19:00. `activity` is the answer of the API, or a function that gives it. */
async function openActivity(page, activity, answers = {}) {
    await page.clock.setFixedTime(MONDAY_EVENING);
    const calls = await mockApi(page, { ...startAnswers(), 'GET /me/activity': activity, ...answers });
    await page.goto('/app/#/account/activity');

    return calls;
}

test('every entry says what happened, and when', async ({ page }) => {
    await openActivity(page, { entries: AS_IN_THE_DESIGN, next: null });

    await expect(page.getByText('Wat je de afgelopen tijd in de app deed. Inloggen wordt 90 dagen bewaard, de rest twee jaar.')).toBeVisible();
    await expect(items(page).getByRole('paragraph')).toHaveText([
        'Aangemeld voor de ronde van donderdag 19 november, 20:00', 'Vandaag, 09:12',
        'Ingelogd met een code', 'Vandaag, 09:10',
        'Telefoonnummer gewijzigd', '12 november, 18:02',
        'Opmerking geplaatst bij de ronde van donderdag 12 november', '10 november, 19:30',
        'Resultaat gemeld van de ronde van maandag 9 november', '9 november, 21:12',
    ]);
    await expect(more(page)).toHaveCount(0);
});

// The focus is on the heading already, so a screen reader tells this only when it is a status.
test('a screen reader hears that the activity is on its way, and then that there is none', async ({ page }) => {
    let release;
    const answer = new Promise((resolve) => { release = () => resolve({ entries: [], next: null }); });
    await openActivity(page, () => answer);
    const outcome = page.getByRole('status').filter({ hasText: 'activiteit' });
    await expect(outcome).toHaveText('Even geduld, je activiteit komt eraan.');
    await outcome.evaluate((element) => { element.dataset.isFirst = 'yes'; });

    release();

    await expect(page.locator('[data-is-first]')).toHaveText('Er staat nog niets in je activiteit.');
});

// Entries stay for two years, so a day and a month alone may mean two days.
test('an entry of another year names that year', async ({ page }) => {
    await openActivity(page, { entries: [entry('api_token.created', { occurredAt: '2025-12-31T23:30:00+01:00' })], next: null });

    await expect(items(page).getByRole('paragraph')).toHaveText(['Koppeling gemaakt', '31 december 2025, 23:30']);
});

const round = { roundStartsAt: NEXT_ROUND };

/** Every line of my-activity.md: the entry, in Dutch and in English. */
const LINES = [
    [entry('participation.signed_up', round), 'Aangemeld voor de ronde van donderdag 19 november, 20:00', 'Signed up for the round of Thursday 19 November, 20:00'],
    [entry('participation.withdrawn', round), 'Afgemeld voor de ronde van donderdag 19 november, 20:00', 'Withdrawn from the round of Thursday 19 November, 20:00'],
    [entry('round.created', round), 'Ronde gepland op donderdag 19 november, 20:00', 'Round planned on Thursday 19 November, 20:00'],
    [entry('round.changed', round), 'Ronde van donderdag 19 november gewijzigd', 'Round of Thursday 19 November changed'],
    [entry('round.cancelled', round), 'Gemeld dat de ronde van donderdag 19 november niet doorging', 'Reported that the round of Thursday 19 November did not take place'],
    [entry('round.deleted'), 'Ronde verwijderd', 'Round deleted'],
    [entry('comment.added', round), 'Opmerking geplaatst bij de ronde van donderdag 19 november', 'Comment added to the round of Thursday 19 November'],
    [entry('comment.deleted', round), 'Opmerking verwijderd bij de ronde van donderdag 19 november', 'Comment deleted from the round of Thursday 19 November'],
    [entry('report.submitted', round), 'Resultaat gemeld van de ronde van donderdag 19 november', 'Result reported for the round of Thursday 19 November'],
    [entry('report.deleted', round), 'Resultaat verwijderd van de ronde van donderdag 19 november', 'Result deleted for the round of Thursday 19 November'],
    [entry('account.logged_in', { changes: changedTo({ method: 'code' }) }), 'Ingelogd met een code', 'Logged in with a code'],
    [entry('account.logged_in', { changes: changedTo({ method: 'password' }) }), 'Ingelogd met een wachtwoord', 'Logged in with a password'],
    [entry('account.logged_in', { changes: changedTo({ method: 'invitation' }) }), 'Ingelogd met een uitnodiging', 'Logged in with an invitation'],
    [entry('account.password_changed'), 'Wachtwoord ingesteld', 'Password set'],
    [entry('member.contact_details_changed', { changes: changedTo({ phone: null }) }), 'Telefoonnummer gewijzigd', 'Phone number changed'],
    [entry('member.contact_details_changed', { changes: changedTo({ address: null }) }), 'Adres gewijzigd', 'Address changed'],
    [entry('member.contact_details_changed', { changes: changedTo({ phone: null, address: null }) }), 'Telefoonnummer en adres gewijzigd', 'Phone number and address changed'],
    [entry('member.consent_changed', { changes: changedTo({ consentContactShare: true }) }), 'Telefoon en adres zichtbaar gemaakt voor andere lopers', 'Phone and address made visible to other walkers'],
    [entry('member.consent_changed', { changes: changedTo({ consentContactShare: false }) }), 'Telefoon en adres verborgen voor andere lopers', 'Phone and address hidden from other walkers'],
    [entry('member.open_round_notifications_changed', { changes: changedTo({ notifyOpenRounds: true }) }), 'Mail over open rondes aangezet', 'Email about open rounds turned on'],
    [entry('member.open_round_notifications_changed', { changes: changedTo({ notifyOpenRounds: false }) }), 'Mail over open rondes uitgezet', 'Email about open rounds turned off'],
    [entry('member.language_changed', { changes: changedTo({ language: 'nl' }) }), 'Taal ingesteld op Nederlands', 'Language set to Dutch'],
    [entry('member.language_changed', { changes: changedTo({ language: 'en' }) }), 'Taal ingesteld op Engels', 'Language set to English'],
    [entry('api_token.created'), 'Koppeling gemaakt', 'Integration created'],
    [entry('api_token.revoked'), 'Koppeling ingetrokken', 'Integration revoked'],
    [entry('api_token.limit_reached'), 'Daglimiet van een koppeling bereikt', 'Daily limit of an integration reached'],
    [entry('participation.walker_removed', round), 'Loper afgemeld voor de ronde van donderdag 19 november', 'Walker removed from the round of Thursday 19 November'],
    [entry('participation.withdrawn_automatically', round), 'Loper automatisch afgemeld voor de ronde van donderdag 19 november', 'Walker automatically withdrawn from the round of Thursday 19 November'],
    [entry('member.added'), 'Lid toegevoegd', 'Member added'],
    [entry('member.changed'), 'Gegevens van een lid gewijzigd', 'Details of a member changed'],
    [entry('member.roles_changed'), 'Rollen van een lid gewijzigd', 'Roles of a member changed'],
    [entry('member.deactivated'), 'Lid op non-actief gezet', 'Member deactivated'],
    [entry('member.reactivated'), 'Lid weer actief gemaakt', 'Member reactivated'],
    [entry('member.erased'), 'Gegevens van een lid gewist', 'Details of a member erased'],
    [entry('account.erased'), 'Gegevens van een lid gewist', 'Details of a member erased'],
    [entry('audit.actor_name_erased'), 'Gegevens van een lid gewist', 'Details of a member erased'],
    [entry('account.invitation_issued'), 'Uitnodiging gestuurd', 'Invitation sent'],
    [entry('account.mailed_logins_ended'), 'Codes en uitnodigingen van een lid gestopt', 'Codes and invitations of a member ended'],
    [entry('account.remembered_logins_ended'), 'Lid overal uitgelogd', 'Member logged out everywhere'],
    [entry('account.old_address_access_ended'), 'Toegang via oud e-mailadres gestopt', 'Access through old email address ended'],
    [entry('meeting_point.created'), 'Startpunt toegevoegd', 'Meeting point added'],
    [entry('meeting_point.changed'), 'Startpunt gewijzigd', 'Meeting point changed'],
    [entry('meeting_point.archived'), 'Startpunt gearchiveerd', 'Meeting point archived'],
    [entry('meeting_point.restored'), 'Startpunt teruggezet', 'Meeting point restored'],
    [entry('outcome.created'), 'Uitkomst toegevoegd', 'Outcome added'],
    [entry('outcome.changed'), 'Uitkomst gewijzigd', 'Outcome changed'],
    [entry('outcome.archived'), 'Uitkomst gearchiveerd', 'Outcome archived'],
    [entry('outcome.restored'), 'Uitkomst teruggezet', 'Outcome restored'],
    [entry('setting.changed'), 'Instellingen gewijzigd', 'Settings changed'],
    [entry('setting.image_changed'), 'Logo of afbeelding gewijzigd', 'Logo or image changed'],
];

for (const [language, column] of [['nl', 1], ['en', 2]]) {
    test(`every action has the line of my-activity.md in ${language}`, async ({ page }) => {
        await openActivity(page, { entries: LINES.map(([line]) => line), next: null }, { 'GET /me': { ...MARY, language } });

        await expect(lines(page)).toHaveText(LINES.map((line) => line[column]));
    });
}

// The log holds the id of a round, and a deleted round has no date.
test('a line about a deleted round says "a round"', async ({ page }) => {
    const actions = [
        'participation.signed_up', 'participation.withdrawn', 'participation.walker_removed', 'participation.withdrawn_automatically',
        'round.created', 'round.changed', 'round.cancelled', 'comment.added', 'comment.deleted', 'report.submitted', 'report.deleted',
    ];

    await openActivity(page, { entries: actions.map((action) => entry(action)), next: null });

    await expect(lines(page)).toHaveText([
        'Aangemeld voor een ronde',
        'Afgemeld voor een ronde',
        'Loper afgemeld voor een ronde',
        'Loper automatisch afgemeld voor een ronde',
        'Een ronde gepland',
        'Een ronde gewijzigd',
        'Gemeld dat een ronde niet doorging',
        'Opmerking geplaatst bij een ronde',
        'Opmerking verwijderd bij een ronde',
        'Resultaat gemeld van een ronde',
        'Resultaat verwijderd van een ronde',
    ]);
});

for (const [state, unknown] of [
    ['an action the app does not know', entry('round.exported')],
    ['a way to log in that the app does not know', entry('account.logged_in', { changes: changedTo({ method: 'passkey' }) })],
    ['a change of details that names neither phone nor address', entry('member.contact_details_changed')],
]) {
    test(`${state} reads "Something changed", not its code`, async ({ page }) => {
        await openActivity(page, { entries: [unknown], next: null });

        await expect(lines(page)).toHaveText(['Iets gewijzigd']);
    });
}

test('"Load more" adds the next page and moves the focus to its first line', async ({ page }) => {
    const calls = await openActivity(page, pages({ entries: [entry('api_token.revoked')], next: null }));
    await expect(items(page)).toHaveCount(50);

    await more(page).click();

    await expect(items(page)).toHaveCount(51);
    await expect(items(page).nth(50)).toBeFocused();
    await expect(items(page).nth(50)).toHaveCSS('outline-style', 'solid');
    await expect(items(page).nth(50)).toContainText('Koppeling ingetrokken');
    await expect(more(page)).toHaveCount(0);
    expect(calls.filter(({ key }) => key === 'GET /me/activity').map(({ query }) => query)).toEqual(['', `?before=${LAST_SHOWN}`]);
});

test('the page says that the list is on its way while the answer is slow', async ({ page }) => {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, { ...startAnswers(), 'GET /me/activity': { entries: AS_IN_THE_DESIGN, next: null } });
    const release = await hold(page, '**/me/activity*');
    const waiting = page.getByText('Even geduld, je activiteit komt eraan.');

    await page.goto('/app/#/account/activity');

    await expect(waiting).toBeVisible();
    await expect(heading(page)).toBeVisible();
    release();
    await expect(items(page)).toHaveCount(5);
    await expect(waiting).toHaveCount(0);
});

test('a second tap on "Load more" while the answer is slow adds the next page once', async ({ page }) => {
    const calls = await openActivity(page, pages({ entries: [entry('api_token.revoked')], next: null }));
    await expect(items(page)).toHaveCount(50);

    await clickTwice(page, more(page));

    await expect(items(page)).toHaveCount(51);
    expect(calls.filter(({ key }) => key === 'GET /me/activity').map(({ query }) => query)).toEqual(['', `?before=${LAST_SHOWN}`]);
});

test('a member opens the list and loads more with the keyboard alone', async ({ page }) => {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, { ...startAnswers(), 'GET /me/activity': pages({ entries: [entry('api_token.revoked')], next: null }) });
    await page.goto('/app/#/account');
    await tabTo(page, page.getByRole('link', { name: 'Mijn activiteit' }));
    await page.keyboard.press('Enter');
    await expect(heading(page)).toBeFocused();

    await tabTo(page, more(page));
    await page.keyboard.press('Enter');

    await expect(items(page).nth(50)).toBeFocused();
});

for (const [state, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    test(`the list stays, with "Load more", when ${state} on the next page`, async ({ page }) => {
        await openActivity(page, pages(answer));

        await more(page).click();

        await expect(page.getByRole('alert')).toContainText(message);
        await expect(items(page)).toHaveCount(50);
        await expect(more(page)).toBeVisible();
    });
}

test('a member whose session ended on the next page gets the login page', async ({ page }) => {
    await openActivity(page, pages([401, {}]));

    await more(page).click();

    await expect(page.getByRole('button', { name: 'Stuur me een code per mail' })).toBeVisible();
});

test('a member whose session ended gets the login page', async ({ page }) => {
    await openActivity(page, [401, {}]);

    await expect(page.getByRole('button', { name: 'Stuur me een code per mail' })).toBeVisible();
});

test('a failure with nothing to show is a page of its own', async ({ page }) => {
    await openActivity(page, [500, {}]);

    await expect(page.getByRole('heading', { level: 1, name: 'Hier liep iets mis' })).toBeVisible();
});

test('an empty list says so', async ({ page }) => {
    await openActivity(page, { entries: [], next: null });

    await expect(heading(page)).toBeVisible();
    await expect(page.getByText('Er staat nog niets in je activiteit.')).toBeVisible();
    await expect(page.getByRole('main').getByRole('list')).toHaveCount(0);
});

test('a member who returns to the app after a minute sees what happened since', async ({ page }) => {
    let entries = [entry('api_token.created')];
    await openActivity(page, () => ({ entries, next: null }));
    await expect(items(page)).toHaveCount(1);
    entries = [entry('api_token.revoked'), ...entries];

    await page.clock.setFixedTime('2026-11-16T18:02:00Z');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(items(page)).toHaveCount(2);
});

// A new load would take the pages that the member asked for away.
test('a member who loaded more keeps that list on return to the app', async ({ page }) => {
    const calls = await openActivity(page, pages({ entries: [entry('api_token.revoked')], next: null }));
    await more(page).click();
    await expect(items(page)).toHaveCount(51);

    await page.clock.setFixedTime('2026-11-16T18:02:00Z');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await page.getByRole('link', { name: 'Start' }).click();
    expect(calls.filter(({ key }) => key === 'GET /me/activity')).toHaveLength(2);
});

// The lines come from what the API puts in the log, so one walk goes without answers of a test.
test('a walker finds the login and a changed setting in the list', async ({ page }) => {
    const walker = await createWalker('Mary');
    await page.goto('/app/#/account/notifications');
    await page.getByLabel('E-mailadres').fill(walker.email);
    await page.getByLabel('Wachtwoord', { exact: true }).fill(walker.password);
    await page.keyboard.press('Enter');
    await page.getByRole('checkbox').check();
    await page.getByRole('button', { name: 'Opslaan' }).click();
    await expect(notice(page)).toHaveText('Je gegevens zijn opgeslagen.');

    await page.getByRole('link', { name: 'Mijn account', exact: true }).click();
    await page.getByRole('link', { name: 'Mijn activiteit' }).click();

    await expect(lines(page).filter({ hasText: 'Mail over open rondes aangezet' })).toHaveCount(1);
    await expect(lines(page).filter({ hasText: 'Ingelogd met een wachtwoord' })).not.toHaveCount(0);
    await expect(lines(page).filter({ hasText: 'Ingelogd met een uitnodiging' })).toHaveCount(1);
    await expect(lines(page).filter({ hasText: 'Iets gewijzigd' })).toHaveCount(0);
});
