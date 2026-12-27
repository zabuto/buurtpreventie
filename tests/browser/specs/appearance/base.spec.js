import { expect, expectAccessible, expectReflow, mockApi, test } from '../../support/test.js';

const WALKER = { displayName: 'Mary V.', roles: [] };

for (const [state, address, heading, answers] of [
    ['an unknown page', '#/unknown', 'Pagina niet gevonden', {}],
    ['a page that has yet to come', '#/calendar', 'Kalender', {}],
    ['a failure of the app', '#/', 'Hier liep iets mis', { 'GET /config': [500, {}] }],
    ['a failure to read who is logged in', '#/', 'Hier liep iets mis', { 'GET /me': [500, {}] }],
    ['no connection', '#/', 'Er ging iets mis', { 'GET /config': 'no connection' }],
]) {
    test(`${state} is accessible and fits the screen`, async ({ page }) => {
        await mockApi(page, { 'GET /me': WALKER, ...answers });

        await page.goto(`/app/${address}`);

        await expect(page.getByRole('heading', { level: 1, name: heading })).toBeVisible();
        await expectAccessible(page);
        await expectReflow(page);
    });
}
