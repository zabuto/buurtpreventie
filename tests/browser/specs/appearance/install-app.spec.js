import { contrast } from '../../support/contrast.js';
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

// WCAG 1.4.11: what shows the choice has a contrast of 3:1 with what is around it, and the background alone has not.
test('the border of the chosen phone stands out', async ({ page }) => {
    await openInstallApp(page);

    const [border, inside, around] = await page.locator('.segments input:checked + label').evaluate((label) => [
        getComputedStyle(label).borderTopColor,
        getComputedStyle(label).backgroundColor,
        getComputedStyle(label.closest('.segments')).backgroundColor,
    ]);

    expect(contrast(border, inside)).toBeGreaterThanOrEqual(3);
    expect(contrast(border, around)).toBeGreaterThanOrEqual(3);
});
