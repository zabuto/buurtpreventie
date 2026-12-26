import { expectGoodAppearance } from '../../support/appearance.js';
import { expect, mockApi, test } from '../../support/test.js';
import { gap, MARY, MONDAY_EVENING, round, startAnswers } from '../../support/rounds.js';

const LONG_NAME = 'Maximiliana-Alexandrina van den Bovenkamp';

const FULL = {
    upcoming: [round('2026-11-19T19:00:00Z', ['Mary', 'Peter']), round('2026-11-26T19:00:00Z', ['Mary'])],
    toReport: [round('2026-11-12T19:00:00Z', ['Mary', 'Joost'])],
    gaps: [gap('2026-11-16T19:00:00Z', ['Joost']), gap('2026-11-17T18:30:00Z', ['Fatima'])],
};

async function openStart(page, lists, answers = {}) {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, { ...startAnswers(lists), ...answers });
    await page.goto('/app/');
    await expect(page.getByRole('heading', { name: 'Loopmaatje nodig' })).toBeVisible();
}

for (const [state, lists] of [
    ['with everything on it', FULL],
    ['without rounds', {}],
    ['during a round', {
        ...FULL,
        current: [round('2026-11-16T17:30:00Z', ['Mary', 'Daan'], { status: 'walked', reported: false, meetingPoint: 'playground Lime Square' })],
    }],
    ['with only the own round open', { gaps: [gap('2026-11-16T19:00:00Z', ['Mary'], { signedUp: true })] }],
    ['with long names', {
        me: { ...MARY, displayName: LONG_NAME },
        current: [round('2026-11-16T17:30:00Z', [LONG_NAME, 'Wilhelmina-Constantia Vandermeulen'], { reported: false, meetingPoint: 'Neighbourhoodcentreentrance at the playground' })],
        upcoming: [round('2026-11-19T19:00:00Z', [LONG_NAME, 'Wilhelmina-Constantia Vandermeulen'])],
        gaps: [gap('2026-11-16T19:00:00Z', ['Wilhelmina-Constantia Vandermeulen', 'Peter'])],
    }],
]) {
    test(`Start ${state}`, async ({ page }) => {
        await openStart(page, lists);

        await expectGoodAppearance(page);
    });
}

test('Start after a sign-up', async ({ page }) => {
    await openStart(page, FULL, { [`PUT /rounds/${FULL.gaps[0].id}/walkers/me`]: [204] });
    await page.getByRole('button', { name: /Ik loop mee/ }).first().click();
    await expect(page.getByRole('button', { name: 'Ongedaan maken' })).toBeVisible();

    await expectGoodAppearance(page);
});

test('Start after a sign-up without a connection', async ({ page }) => {
    await openStart(page, FULL, { [`PUT /rounds/${FULL.gaps[0].id}/walkers/me`]: 'no connection' });
    await page.getByRole('button', { name: /Ik loop mee/ }).first().click();
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});
