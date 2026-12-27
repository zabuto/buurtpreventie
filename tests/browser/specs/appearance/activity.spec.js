import { AS_IN_THE_DESIGN, entry } from '../../support/activity.js';
import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, test } from '../../support/test.js';

async function openActivity(page, activity, answers = {}) {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, { ...startAnswers(), 'GET /me/activity': activity, ...answers });
    await page.goto('/app/#/account/activity');
    await expect(page.locator('.screen-activity')).toBeVisible();
}

for (const language of ['nl', 'en']) {
    test(`the activity of a member in ${language}, with more to load`, async ({ page }) => {
        await openActivity(page, { entries: AS_IN_THE_DESIGN, nextPage: 2 }, { 'GET /me': { ...MARY, language } });

        await expectGoodAppearance(page);
    });
}

test('the activity without an entry', async ({ page }) => {
    await openActivity(page, { entries: [], nextPage: null });

    await expectGoodAppearance(page);
});

test('the activity after the next page failed', async ({ page }) => {
    await openActivity(page, (request) => (request.url().endsWith('page=1') ? { entries: [entry('member.erased')], nextPage: 2 } : {}));
    await page.route('**/me/activity?page=2', (route) => route.abort('internetdisconnected'));
    await page.getByRole('button', { name: 'Meer laden' }).click();
    await expect(page.getByRole('alert')).toBeVisible();

    await expectGoodAppearance(page);
});
