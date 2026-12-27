import { expect, mockApi, tabTo, test } from '../../support/test.js';
import { MARY, round, startAnswers } from '../../support/rounds.js';

const EIGHT_O_CLOCK = '2026-11-16T19:00:00Z';

const card = (page) => page.getByRole('link', { name: /^(Je ronde begint zo|Je loopt nu een ronde)/ });
const buddyNeeded = (page) => page.getByRole('region', { name: 'Loopmaatje nodig' });

/**
 * Start at a moment of 16 November 2026, given in UTC. The clock runs from there: a test that depends on a second
 * stops it with pauseAt(), as runFor() alone adds to the time that passes by itself.
 */
async function openStart(page, time, lists) {
    await page.clock.install({ time: `2026-11-16T${time}Z` });
    const calls = await mockApi(page, startAnswers(lists));
    await page.goto('/app/');
    await expect(page.locator('#open-rounds')).toBeVisible();

    return calls;
}

test('during a round Start opens with a card that leads to it', async ({ page }) => {
    const current = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { status: 'walked', reported: false, meetingPoint: 'playground Lime Square' });
    await openStart(page, '19:30:00', { current: [current] });

    await expect(card(page)).toHaveText(/^\s*Je loopt nu een ronde\s+Gestart om 20:00 · jij en Daan\s+Start: playground Lime Square\s*$/);
    await expect(card(page)).toHaveAttribute('href', `#/rounds/${current.id}`);
});

test('the meeting point has the language of the association, for a member who reads another', async ({ page }) => {
    const current = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false, meetingPoint: 'speeltuin Lindeplein' });
    await openStart(page, '19:30:00', { current: [current], me: { ...MARY, language: 'en' } });

    const place = page.getByText('speeltuin Lindeplein', { exact: true });

    await expect(place).toHaveAttribute('lang', 'nl');
});

test('a round without a meeting point has a card without that line', async ({ page }) => {
    await openStart(page, '19:30:00', { current: [round(EIGHT_O_CLOCK, ['Mary'], { status: 'not_walked', reported: false })] });

    await expect(card(page)).toHaveText(/^\s*Je loopt nu een ronde\s+Gestart om 20:00 · alleen jij\s*$/);
});

// The card is dark in light mode and light in dark mode, so a fixed colour would fade on one of the two.
for (const [colorScheme, color] of [['light', 'rgb(255, 255, 255)'], ['dark', 'rgb(22, 25, 29)']]) {
    test(`the card shows a walker in the colour of its text in ${colorScheme} mode`, async ({ page }) => {
        await page.emulateMedia({ colorScheme });
        await openStart(page, '19:30:00', { current: [round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false })] });

        const walker = card(page).locator('.round-under-way-mark .icon');
        await expect(walker).toBeVisible();
        await expect(walker).toHaveCSS('stroke', color);
        await expect(walker.locator('circle')).toHaveCSS('fill', color);
    });
}

for (const [moment, time, isShown] of [
    ['16 minutes before the start', '18:44:00', false],
    ['15 minutes before the start', '18:45:00', true],
    ['a minute before four hours have passed', '22:59:00', true],
    ['four hours after the start', '23:00:00', false],
]) {
    test(`the card of a round is ${isShown ? 'there' : 'not there'} ${moment}`, async ({ page }) => {
        await openStart(page, time, { current: [round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false })] });

        await expect(card(page)).toHaveCount(isShown ? 1 : 0);
    });
}

for (const [state, more] of [
    ['has a report', { status: 'walked', reported: true }],
    ['was cancelled', { status: 'cancelled', reported: false }],
]) {
    test(`a round that ${state} has no card`, async ({ page }) => {
        await openStart(page, '19:30:00', { current: [round(EIGHT_O_CLOCK, ['Mary', 'Daan'], more)] });

        await expect(card(page)).toHaveCount(0);
    });
}

test('a round that starts while Start is open gets its card and its words without a new request', async ({ page }) => {
    const calls = await openStart(page, '18:44:30', { upcoming: [round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false })] });
    const requests = calls.length;
    await page.clock.pauseAt('2026-11-16T18:44:59Z');
    await expect(card(page)).toHaveCount(0);

    await page.clock.runFor('00:01');
    await expect(card(page)).toContainText('Je ronde begint zo');
    await expect(card(page)).toContainText('Start om 20:00');

    await page.clock.runFor('14:59');
    await expect(card(page)).toContainText('Je ronde begint zo');

    await page.clock.runFor('00:01');
    await expect(card(page)).toContainText('Je loopt nu een ronde');
    await expect(card(page)).toContainText('Gestart om 20:00');
    expect(calls).toHaveLength(requests);
});

test('the card goes four hours after the start while Start is open', async ({ page }) => {
    await openStart(page, '22:59:30', { current: [round(EIGHT_O_CLOCK, ['Mary'], { status: 'not_walked', reported: false })] });
    await page.clock.pauseAt('2026-11-16T22:59:59Z');
    await expect(card(page)).toHaveCount(1);

    await page.clock.runFor('00:01');

    await expect(card(page)).toHaveCount(0);
});

test('a phone that slept shows the card as soon as the walker looks at it', async ({ page }) => {
    await openStart(page, '18:44:30', { upcoming: [round(EIGHT_O_CLOCK, ['Mary'], { reported: false })] });

    await page.clock.setSystemTime('2026-11-16T18:45:10Z');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(card(page)).toContainText('Je ronde begint zo');
});

test('of two rounds at the same time the earliest is on the card', async ({ page }) => {
    const late = round('2026-11-16T19:30:00Z', ['Mary', 'Peter'], { reported: false });
    await openStart(page, '19:20:00', { current: [round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false }), late], upcoming: [late] });

    await expect(card(page)).toHaveCount(1);
    await expect(card(page)).toContainText('jij en Daan');
    await expect(page.getByRole('region', { name: 'Je ronde hierna' })).toContainText('Ma 16 november, 20:30');
});

test('the round on the card is not the next round as well', async ({ page }) => {
    const soon = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false });
    await openStart(page, '18:50:00', { current: [soon], upcoming: [soon, round('2026-11-21T09:00:00Z', ['Mary', 'Ruud'], { daypart: 'morning' })] });

    const next = page.getByRole('region', { name: 'Je ronde hierna' });
    await expect(next).toContainText('Za 21 november, 10:00');
    await expect(next).toContainText('Daarna heb je nog geen ronde gepland.');
    await expect(page.getByRole('region', { name: 'Je volgende ronde' })).toHaveCount(0);
});

test('the round on the card is not in "To do" as well, and an older one is', async ({ page }) => {
    const current = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { status: 'walked', reported: false });
    const older = round('2026-11-12T19:00:00Z', ['Mary', 'Joost'], { status: 'walked', reported: false });
    await openStart(page, '19:30:00', { current: [current], toReport: [current, older] });

    await expect(page.getByRole('region', { name: 'Nog te doen' })).toHaveCount(1);
    await expect(page.getByRole('region', { name: 'Nog te doen' })).toContainText('Do 12 november, 20:00');
});

test('Start asks for the rounds from four hours ago until fifteen minutes from the moment it opens', async ({ page }) => {
    const calls = await openStart(page, '19:30:00', {});

    const [query] = calls.map((call) => new URLSearchParams(call.query)).filter((search) => search.get('view') === 'all');
    expect(query.get('from')).toMatch(/^2026-11-16T15:30:\d{2}Z$/);
    expect(query.get('to')).toMatch(/^2026-11-16T19:45:\d{2}Z$/);
});

test('a walker opens the round from the card with the keyboard alone', async ({ page }) => {
    const current = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false });
    await openStart(page, '19:30:00', { current: [current] });

    await tabTo(page, card(page), 'Shift+Tab');
    await page.keyboard.press('Enter');

    await expect(page).toHaveURL(new RegExp(`#/rounds/${current.id}$`));
});

test('the card speaks English to a member who reads English', async ({ page }) => {
    await page.clock.install({ time: '2026-11-16T18:50:00Z' });
    const current = round(EIGHT_O_CLOCK, ['Mary', 'Daan'], { reported: false });
    await mockApi(page, startAnswers({ current: [current], me: { ...MARY, language: 'en' } }));
    await page.goto('/app/');

    await expect(page.getByRole('link', { name: /^Your round starts soon/ })).toContainText('Starts at 20:00 · you and Daan');
    await page.clock.runFor('10:00');
    await expect(page.getByRole('link', { name: /^You are on a round/ })).toContainText('Started at 20:00');
});
