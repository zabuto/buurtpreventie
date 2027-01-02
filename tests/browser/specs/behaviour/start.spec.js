import { expect, hold, mockApi, notice, tabTo, test } from '../../support/test.js';
import { gap, MARY, MONDAY_EVENING, round, startAnswers } from '../../support/rounds.js';

const next = (page) => page.getByRole('region', { name: 'Je volgende ronde' });
const open = (page) => page.getByRole('region', { name: 'Loopmaatje nodig' });

async function openStart(page, lists = {}, now = MONDAY_EVENING, answers = {}) {
    await page.clock.setFixedTime(now);
    const calls = await mockApi(page, { ...startAnswers(lists), ...answers });
    await page.goto('/app/');
    await expect(open(page)).toBeVisible();

    return calls;
}

for (const [time, dutch, english] of [
    ['05:59', 'Goedenacht', 'Good evening'],
    ['06:00', 'Goedemorgen', 'Good morning'],
    ['12:00', 'Goedemiddag', 'Good afternoon'],
    ['18:00', 'Goedenavond', 'Good evening'],
    ['00:00', 'Goedenacht', 'Good evening'],
]) {
    test(`at ${time} in the Netherlands Start greets with "${english}"`, async ({ page }) => {
        const now = `2026-11-16T${time}:00+01:00`;
        await page.clock.setFixedTime(now);
        let language = 'nl';
        await mockApi(page, { ...startAnswers(), 'GET /me': () => ({ ...MARY, language }) });

        await page.goto('/app/');
        await expect(page.getByRole('heading', { level: 1 })).toHaveText(`${dutch}, Mary`);
        language = 'en';
        await page.reload();

        await expect(page.getByRole('heading', { level: 1 })).toHaveText(`${english}, Mary`);
    });
}

test('the next round names the day, the time and who walks along', async ({ page }) => {
    const first = round('2026-11-19T19:00:00Z', ['Mary', 'Peter']);

    await openStart(page, { upcoming: [first] });

    await expect(next(page)).toContainText('Do 19 november, 20:00');
    await expect(next(page)).toContainText('Avond · jij en Peter');
    await expect(next(page).getByRole('link', { name: /19 november/ })).toHaveAttribute('href', `#/rounds/${first.id}`);
});

for (const [walkers, names] of [[['Mary'], 'alleen jij'], [['Anna', 'Mary', 'Peter'], 'jij, Anna en Peter']]) {
    test(`a round of ${walkers.length} says who walks along`, async ({ page }) => {
        await openStart(page, { upcoming: [round('2026-11-19T19:00:00Z', walkers)] });

        await expect(next(page)).toContainText(`Avond · ${names}`);
    });
}

for (const [count, text] of [[0, 'Daarna heb je nog geen ronde gepland.'], [1, 'Daarna nog 1 ronde'], [2, 'Daarna nog 2 rondes']]) {
    test(`with ${count} rounds after the next one Start says how many follow`, async ({ page }) => {
        const days = ['19', '20', '21'].slice(0, count + 1);

        await openStart(page, { upcoming: days.map((day) => round(`2026-11-${day}T19:00:00Z`, ['Mary', 'Peter'])) });

        await expect(next(page)).toContainText(text);
        await expect(next(page).getByRole('link', { name: /Mijn rondes/ })).toHaveCount(count > 0 ? 1 : 0);
    });
}

test('a walker without a round sees no next round and nothing to do', async ({ page }) => {
    await openStart(page);

    await expect(next(page)).toHaveCount(0);
    await expect(page.getByRole('region', { name: 'Nog te doen' })).toHaveCount(0);
});

test('a walked round without a report is something to do', async ({ page }) => {
    const walked = round('2026-11-12T19:00:00Z', ['Mary', 'Peter']);

    const calls = await openStart(page, { toReport: [walked] });

    const todo = page.getByRole('region', { name: 'Nog te doen' });
    await expect(todo).toContainText('Do 12 november, 20:00 · jij en Peter');
    await expect(todo.getByRole('link', { name: /Resultaat melden/ })).toHaveAttribute('href', `#/report/${walked.id}`);
    expect(calls.map((call) => call.key + call.query)).toContain('GET /me/rounds?view=to_report&limit=2');
});

test('rounds that need a walker are counted and shown, but not the one the walker is on', async ({ page }) => {
    const own = gap('2026-11-16T19:00:00Z', ['Mary'], { signedUp: true });
    const other = gap('2026-11-17T18:30:00Z', ['Fatima']);

    await openStart(page, { gaps: [own, other, gap('2026-11-18T18:30:00Z', ['Peter'])] });

    await expect(open(page).getByRole('article')).toHaveCount(2);
    await expect(open(page).getByText('2 rondes in de komende 7 dagen')).toBeAttached();
    await expect(open(page).getByRole('article').first()).toContainText('Di 17 nov, 19:30');
    await expect(open(page).getByRole('article').first()).toContainText('Avond · Fatima');
    await expect(open(page).getByRole('link', { name: /17 nov/ })).toHaveAttribute('href', `#/rounds/${other.id}`);
});

// The green area is dark in dark mode, too close to the card to show its edge.
for (const [colorScheme, edge] of [['light', /^rgba\(0, 0, 0, 0\)/], ['dark', /^rgb\(46, 110, 102\)/]]) {
    test(`the tick of a week without open rounds has ${colorScheme === 'dark' ? 'an edge' : 'no edge'} in ${colorScheme} mode`, async ({ page }) => {
        await page.emulateMedia({ colorScheme });
        await openStart(page);

        await expect(open(page).locator('.round-check')).toHaveCSS('box-shadow', edge);
    });
}

test('without a round that needs a walker Start offers to plan one', async ({ page }) => {
    await openStart(page);

    await expect(open(page)).toContainText('Alle rondes hebben genoeg lopers');
    await expect(open(page).getByRole('link', { name: 'Ronde plannen' })).toHaveAttribute('href', '#/rounds/new');
});

test('Start does not say that every round has enough walkers when the own round does not', async ({ page }) => {
    await openStart(page, { gaps: [gap('2026-11-16T19:00:00Z', ['Mary'], { signedUp: true })] });

    await expect(open(page)).not.toContainText('Alle rondes hebben genoeg lopers');
    await expect(open(page)).toContainText('Alleen je eigen ronde zoekt een loopmaatje');
});

test.describe('on a phone in another time zone', () => {
    test.use({ timezoneId: 'Pacific/Auckland' });

    test('"Today" and the times follow the clock in the Netherlands', async ({ page }) => {
        await openStart(page, { gaps: [gap('2026-11-16T22:30:00Z', ['Peter']), gap('2026-11-16T23:30:00Z', ['Fatima'])] });

        const [today, tomorrow] = [open(page).getByRole('article').first(), open(page).getByRole('article').last()];
        await expect(today).toContainText('Ma 16 nov, 23:30');
        await expect(today).toContainText('Vandaag');
        await expect(tomorrow).toContainText('Di 17 nov, 00:30');
        await expect(tomorrow).not.toContainText('Vandaag');
    });
});

test('signing up takes one tap, and no notice leaves by itself', async ({ page }) => {
    await page.clock.install({ time: MONDAY_EVENING });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    const lists = { gaps: [wanted] };
    const calls = await mockApi(page, {
        ...startAnswers(),
        'GET /staffing-gaps': () => ({ gaps: lists.gaps }),
        [`PUT /rounds/${wanted.id}/walkers/me`]: () => { lists.gaps = []; return [204]; },
        [`DELETE /rounds/${wanted.id}/walkers/me`]: () => { lists.gaps = [wanted]; return [204]; },
    });
    await page.goto('/app/');

    await page.getByRole('button', { name: 'Ik loop mee, maandag 16 november, 20:00' }).click();

    await expect(notice(page)).toContainText('Je loopt mee op maandag 16 november, 20:00.');
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
    await page.clock.fastForward('02:00');
    await expect(notice(page)).toContainText('Je loopt mee op');

    await page.getByRole('button', { name: 'Ongedaan maken' }).click();
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');
    await expect(open(page).getByRole('article')).toHaveCount(1);
    await page.clock.fastForward('02:00');
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');
    const token = calls.find((call) => call.key.startsWith('PUT')).headers['csrf-token'];
    expect(token.length).toBeGreaterThanOrEqual(24);
});

test('the notice of a sign-up goes when the walker opens another page', async ({ page }) => {
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: [204] });
    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();

    await page.getByRole('link', { name: 'Kalender' }).click();

    await expect(page.getByRole('heading', { level: 1, name: 'Kalender' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toHaveCount(0);
});

/** What a tap in the middle of the link would reach at the first moment of the animation of the bar. */
function reachedAtStartOf(bar, link) {
    return bar.evaluate((element, target) => {
        const [slide] = element.getAnimations();
        slide.currentTime = 0;
        const { x, y, width, height } = target.getBoundingClientRect();

        return target.contains(document.elementFromPoint(x + width / 2, y + height / 2));
    }, link);
}

/** Holds every animation at its start, as it would be over before the test looks. */
function keepAnimations(page) {
    return page.addInitScript(() => {
        document.addEventListener('animationstart', (event) => event.target.getAnimations().forEach((animation) => animation.pause()), true);
    });
}

test('a notice that slides in never takes a tap meant for a tab', async ({ page }) => {
    await keepAnimations(page);
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: [204] });
    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();

    const tab = await page.getByRole('link', { name: 'Kalender' }).elementHandle();

    expect(await reachedAtStartOf(page.locator('.notice'), tab)).toBe(true);
});

test('a problem that slides in never takes a tap meant for the account', async ({ page }) => {
    await keepAnimations(page);
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: 'no connection' });
    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await expect(page.locator('.problem-bar')).toBeVisible();

    const account = await page.getByRole('link', { name: /Mijn account/ }).elementHandle();

    expect(await reachedAtStartOf(page.locator('.problem-bar'), account)).toBe(true);
});

test('tapping "I\'ll join" twice signs up once', async ({ page }) => {
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    const calls = await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: [204] });

    await page.getByRole('button', { name: /Ik loop mee/ }).evaluate((button) => { button.click(); button.click(); });
    await expect(notice(page)).toContainText('Je loopt mee op');

    expect(calls.filter((call) => call.key.startsWith('PUT'))).toHaveLength(1);
});

test('Start says that the rounds are on their way while the answer is slow', async ({ page }) => {
    await mockApi(page, startAnswers());
    const release = await hold(page, '**/staffing-gaps?*');
    const waiting = page.getByText('Even geduld, je rondes komen eraan.');

    await page.goto('/app/');

    await expect(waiting).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Hoofdmenu' })).toBeVisible();
    release();
    await expect(open(page)).toBeVisible();
    await expect(waiting).toHaveCount(0);
});

for (const roles of [['admin'], ['analyst'], []]) {
    test(`a member with ${roles.join(' and ') || 'no'} role reads which rounds need a buddy, without a button that would be refused`, async ({ page }) => {
        const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);

        await openStart(page, { gaps: [wanted], me: { ...MARY, roles } });

        await expect(open(page).getByRole('article').getByRole('link')).toHaveAttribute('href', `#/rounds/${wanted.id}`);
        await expect(page.getByRole('button', { name: /Ik loop mee/ })).toHaveCount(0);
    });
}

test('two rounds joined on a slow connection both count', async ({ page }) => {
    const [first, second] = [gap('2026-11-16T19:00:00Z', ['Peter']), gap('2026-11-17T19:00:00Z', ['Fatima'])];
    const calls = await openStart(page, { gaps: [first, second] }, MONDAY_EVENING, {
        [`PUT /rounds/${first.id}/walkers/me`]: [204],
        [`PUT /rounds/${second.id}/walkers/me`]: [204],
    });
    const release = await hold(page, `**/rounds/${first.id}/walkers/me`);

    await page.getByRole('button', { name: /16 november/ }).click();
    await page.getByRole('button', { name: /17 november/ }).click();
    await expect(notice(page)).toContainText('dinsdag 17 november');
    release();
    await expect(notice(page)).toContainText('maandag 16 november');

    expect(calls.filter((call) => call.key.startsWith('PUT'))).toHaveLength(2);
});

// The round that was refused leaves the list, so without the problem both seem to have worked.
test('a sign-up that works leaves the problem with another round on the screen', async ({ page }) => {
    const [first, second] = [gap('2026-11-16T19:00:00Z', ['Peter']), gap('2026-11-17T19:00:00Z', ['Fatima'])];
    await openStart(page, { gaps: [first, second] }, MONDAY_EVENING, {
        [`PUT /rounds/${first.id}/walkers/me`]: [409, { type: 'urn:buurtpreventie:problem:round_full', title: 'Deze ronde is vol.' }],
        [`PUT /rounds/${second.id}/walkers/me`]: [204],
    });
    const refuse = await hold(page, `**/rounds/${first.id}/walkers/me`);
    const accept = await hold(page, `**/rounds/${second.id}/walkers/me`);
    await page.getByRole('button', { name: /16 november/ }).click();
    await page.getByRole('button', { name: /17 november/ }).click();
    refuse();
    await expect(page.getByRole('alert')).toContainText('Deze ronde is vol.');

    accept();

    await expect(notice(page)).toContainText('dinsdag 17 november');
    await expect(page.getByRole('alert')).toContainText('Deze ronde is vol.');
});

test('a walker who has moved on hears that a sign-up failed', async ({ page }) => {
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: [500, {}] });
    const release = await hold(page, `**/rounds/${wanted.id}/walkers/me`);

    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await page.getByRole('link', { name: 'Kalender' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Kalender' })).toBeVisible();
    release();

    await expect(page.getByRole('alert')).toContainText('Je loopt nog niet mee met de ronde.');
    await expect(page.getByRole('heading', { level: 1, name: 'Kalender' })).toBeVisible();
});

test('a slow answer from before a sign-up does not bring the round back', async ({ page }) => {
    await page.clock.install({ time: MONDAY_EVENING });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    let gaps = [wanted];
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => ({ gaps }), [`PUT /rounds/${wanted.id}/walkers/me`]: () => { gaps = []; return [204]; } });
    await page.goto('/app/');
    await expect(open(page).getByRole('article')).toHaveCount(1);
    await page.route('**/staffing-gaps?*', async (route) => {
        await held;
        await route.fulfill({ json: { gaps: [wanted] } });
    }, { times: 1 });

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await expect(open(page).getByRole('article')).toHaveCount(0);
    const late = page.waitForResponse('**/staffing-gaps?*');
    release();
    await (await late).finished();
    await page.evaluate(() => new Promise((resolve) => { requestAnimationFrame(() => requestAnimationFrame(resolve)); }));

    await expect(open(page).getByRole('article')).toHaveCount(0);
});

for (const [failure, answer, message] of [
    ['no connection', 'no connection', 'Geen internet. Je loopt nog niet mee met de ronde. Probeer het opnieuw als je weer internet hebt.'],
    ['a round that is full', [409, { type: 'urn:buurtpreventie:problem:round_is_full', title: 'Deze ronde is vol.' }], 'Deze ronde is vol.'],
    ['a failure of the app', [500, {}], 'Er ging iets mis. Je loopt nog niet mee met de ronde. Probeer het opnieuw.'],
]) {
    test(`a sign-up that meets ${failure} says so, and the walker closes the message`, async ({ page }) => {
        const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
        await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: answer });

        await page.getByRole('button', { name: /Ik loop mee/ }).click();

        await expect(page.getByRole('alert')).toHaveText(message);
        await expect(open(page).getByRole('article')).toHaveCount(1);
        await page.getByRole('button', { name: 'Melding sluiten' }).click();
        await expect(page.getByRole('alert')).toHaveCount(0);
    });
}

test('Start asks for its lists again only after more than a minute away', async ({ page }) => {
    await page.clock.install({ time: MONDAY_EVENING });
    const answers = [[], [gap('2026-11-16T19:00:00Z', ['Peter'])], []];
    const calls = await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => ({ gaps: answers.shift() }) });
    const asked = () => calls.filter((call) => call.key === 'GET /staffing-gaps').length;
    const comeBack = () => page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await page.goto('/app/');
    await expect(open(page)).toBeVisible();

    await page.clock.fastForward('00:30');
    await comeBack();
    expect(asked()).toBe(1);
    await page.clock.fastForward('00:31');
    await comeBack();
    await expect(open(page).getByRole('article')).toHaveCount(1);
    expect(asked()).toBe(2);
    await page.clock.fastForward('01:01');
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));

    await expect(open(page).getByRole('article')).toHaveCount(0);
    expect(asked()).toBe(3);
});

test('Start stays as it was when it cannot fetch its lists a second time', async ({ page }) => {
    await page.clock.install({ time: MONDAY_EVENING });
    let gaps = { gaps: [gap('2026-11-16T19:00:00Z', ['Peter'])] };
    await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => gaps });
    await page.goto('/app/');
    await expect(open(page).getByRole('article')).toHaveCount(1);
    gaps = 'no connection';

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(page.getByRole('alert')).toContainText('Geen internet.');
    await expect(open(page).getByRole('article')).toHaveCount(1);
});

test('a session that ended while Start was open leads to the login page with a reason', async ({ page }) => {
    await page.clock.install({ time: MONDAY_EVENING });
    let gaps = { gaps: [] };
    await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => gaps });
    await page.goto('/app/');
    await expect(open(page)).toBeVisible();
    gaps = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

    await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeFocused();
    await expect(page.getByText('Je bent een tijd niet actief geweest. Log opnieuw in.')).toBeVisible();
    await expect(page.getByLabel('E-mailadres')).toHaveValue('mary@example.org');
});

test('a walker signs up and takes it back with the keyboard alone', async ({ page }) => {
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    const calls = await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, {
        [`PUT /rounds/${wanted.id}/walkers/me`]: [204],
        [`DELETE /rounds/${wanted.id}/walkers/me`]: [204],
    });

    await tabTo(page, page.getByRole('button', { name: /Ik loop mee/ }));
    await expect(page.getByRole('button', { name: /Ik loop mee/ })).toHaveCSS('outline-style', 'solid');
    await page.keyboard.press('Space');
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();
    await tabTo(page, page.getByRole('button', { name: 'Ongedaan maken' }));
    await page.keyboard.press('Enter');
    await expect(notice(page)).toHaveText('Je loopt niet meer mee.');

    expect(calls.map((call) => call.key.split(' ')[0]).filter((method) => method !== 'GET')).toEqual(['PUT', 'DELETE']);
});

/** Opens Start with two open rounds, and refreshes it after `place` got the focus and the first round left. */
async function refreshWithoutTheFirst(page, place, left) {
    const first = gap('2026-11-17T19:00:00Z', ['Peter']);
    const second = gap('2026-11-18T19:00:00Z', ['Ruth']);
    let gaps = [first, second];
    await page.clock.install({ time: MONDAY_EVENING });
    await mockApi(page, { ...startAnswers(), 'GET /staffing-gaps': () => ({ gaps }) });
    await page.goto('/app/');
    await place.focus();
    gaps = left === 'nothing' ? [] : [second];

    await page.clock.fastForward('01:01');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await expect(open(page).getByRole('article')).toHaveCount(gaps.length);
}

test('a refresh leaves the focus on the round it was on', async ({ page }) => {
    const wednesday = page.getByRole('button', { name: /Ik loop mee, .*18 november/ });

    await refreshWithoutTheFirst(page, wednesday, 'the second');

    await expect(wednesday).toBeFocused();
});

for (const left of ['the second', 'nothing']) {
    test(`a refresh without the round that has the focus moves it to the heading when it leaves ${left}`, async ({ page }) => {
        await refreshWithoutTheFirst(page, page.getByRole('button', { name: /Ik loop mee, .*17 november/ }), left);

        await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeFocused();
    });
}

// Who zooms in sees a small part of the page, and would miss a message at the start or the end of it.
for (const [what, answer, text] of [
    ['a problem', 'no connection', 'Geen internet.'],
    ['a notice', [204], 'Je loopt mee op'],
]) {
    test(`on a page zoomed in to 400% ${what} stays in sight, and the tabs make room`, async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 256 });
        const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
        await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: answer });

        await page.getByRole('button', { name: /Ik loop mee/ }).click();

        const message = page.getByText(text);
        await expect(message).toBeVisible();
        await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
        const halfway = () => page.evaluate(() => window.scrollTo(0, (document.documentElement.scrollHeight - innerHeight) / 2));
        await expect.poll(async () => { await halfway(); return message.evaluate((element) => element.getBoundingClientRect().top); }).toBeGreaterThanOrEqual(0);
        await expect(message).toBeInViewport({ ratio: 1 });
        await expect(page.getByRole('link', { name: 'Kalender' })).not.toBeInViewport();
    });
}

test('on a page zoomed in to 400% a problem stays in sight when the notice before it leaves no room for both', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 256 });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    const address = `/rounds/${wanted.id}/walkers/me`;
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT ${address}`]: [204], [`DELETE ${address}`]: 'no connection' });
    await page.getByRole('button', { name: /Ik loop mee/ }).click();

    await page.getByRole('button', { name: 'Ongedaan maken' }).click();

    await expect(page.getByText('Geen internet.')).toBeVisible();
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    await page.evaluate(() => window.scrollTo(0, 150));
    await expect(page.getByText('Geen internet.')).toBeInViewport({ ratio: 1 });
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).not.toBeInViewport();
});

test('the tabs make room when they and the messages would cover a third of a small phone', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 440 });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: 'no connection' });
    const calendar = page.getByRole('link', { name: 'Kalender' });
    await expect(calendar).toBeInViewport();

    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    await expect(page.getByText('Geen internet.')).toBeVisible();
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(calendar).not.toBeInViewport();

    await page.getByRole('button', { name: 'Melding sluiten' }).click();
    await expect(calendar).toBeInViewport();
});

for (const [what, answer, text] of [
    ['a problem', 'no connection', 'Geen internet.'],
    ['a notice with a button', [204], 'Ongedaan maken'],
]) {
    test(`${what} leaves the page in sight on a small phone with the largest text at 200%`, async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 568 });
        await page.addInitScript(() => localStorage.setItem('buurtpreventie.text-size', 'extra-large'));
        const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
        await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: answer });
        await page.evaluate(() => { document.documentElement.style.fontSize = '48px'; });

        await page.getByRole('button', { name: /Ik loop mee/ }).click();
        await expect(page.getByText(text)).toBeVisible();

        // The screen is halfway the page, which is higher, so a bar that scrolls along is out of sight there.
        const partInSight = () => page.evaluate(() => {
            const main = document.querySelector('main');
            const box = main.getBoundingClientRect();
            window.scrollBy(0, box.top + box.height / 2 - innerHeight / 2);
            const heights = Array.from({ length: 20 }, (_, index) => (index + 0.5) * innerHeight / 20);

            return heights.filter((height) => main.contains(document.elementFromPoint(innerWidth / 2, height))).length / heights.length;
        });
        await expect.poll(partInSight).toBeGreaterThan(0.5);
    });
}

test('the text of a problem gets a line of its own when the text is large', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 568 });
    const wanted = gap('2026-11-16T19:00:00Z', ['Peter']);
    await openStart(page, { gaps: [wanted] }, MONDAY_EVENING, { [`PUT /rounds/${wanted.id}/walkers/me`]: 'no connection' });
    await page.evaluate(() => { document.documentElement.style.fontSize = '48px'; });

    await page.getByRole('button', { name: /Ik loop mee/ }).click();

    const text = page.getByRole('alert').getByText('Geen internet.');
    await expect(text).toBeVisible();
    expect((await text.boundingBox()).width).toBeGreaterThan(160);
});
