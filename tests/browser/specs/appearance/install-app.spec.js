import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, test } from '../../support/test.js';

async function openInstallApp(page, me = MARY) {
    await mockApi(page, startAnswers({ me }));
    await page.goto('/app/#/account/install-app');
    await expect(page.locator('.screen-install-app')).toBeVisible();
}

for (const language of ['nl', 'en']) {
    for (const phone of ['iPhone', 'Android']) {
        test(`the steps for ${phone} in ${language}`, async ({ page }) => {
            await openInstallApp(page, { ...MARY, language });
            await page.getByRole('radio', { name: phone }).check();

            await expectGoodAppearance(page);
        });
    }
}

test('the page in the installed app', async ({ page }) => {
    await page.addInitScript(() => Object.defineProperty(Navigator.prototype, 'standalone', { get: () => true }));
    await openInstallApp(page);

    await expectGoodAppearance(page);
});
