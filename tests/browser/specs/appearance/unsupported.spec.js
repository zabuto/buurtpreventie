import { expectGoodAppearance } from '../../support/appearance.js';
import { actAsOldBrowser } from '../../support/old-browser.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const LOGO = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="52" height="52"/%3E';

test.use({ allowedErrors: ['SyntaxError'] });

async function openInOldBrowser(page, config = {}) {
    await actAsOldBrowser(page, { knowsModules: true });
    await mockApi(page, { 'GET /config': { ...CONFIG, logoUrl: LOGO, ...config } });
    await page.goto('/app/');
    await expect(page.locator('h1')).toBeVisible();
}

for (const locale of ['nl-NL', 'en-GB']) {
    test.describe(`on a phone in ${locale}`, () => {
        test.use({ locale });

        test('the page for a browser too old for the app', async ({ page }) => {
            await openInOldBrowser(page);

            await expectGoodAppearance(page);
        });
    });
}

test('the page for a browser too old for the app after a tap on the address', async ({ page }) => {
    await openInOldBrowser(page);
    await page.locator('.copy-address').click();
    await expect(page.getByRole('status')).toHaveText('Gekopieerd');

    await expectGoodAppearance(page);
});

// On an old browser, copying can fail without an error.
test('an address that cannot be copied says so', async ({ page }) => {
    await openInOldBrowser(page);
    await page.evaluate(() => { document.execCommand = () => false; });

    await page.locator('.copy-address').click();

    await expect(page.getByRole('status')).toHaveText('Kopiëren lukt niet. Typ het adres over.');
    await expect(page.locator('.copy-hint')).toHaveText('Kopiëren lukt niet. Typ het adres over.');
});

test.describe('on a phone in English', () => {
    test.use({ locale: 'en-GB', allowedErrors: ['SyntaxError', 'Failed to load resource'] });

    test('the message that the app cannot load has each language marked when the texts do not arrive', async ({ page }) => {
        await actAsOldBrowser(page, { knowsModules: true });
        await mockApi(page, {});
        await page.route('**/i18n/en.json', (route) => route.fulfill({ status: 500, body: '' }));

        await page.goto('/app/');

        await expect(page.getByRole('alert').locator('[lang="nl"]')).toHaveText(/De app kan niet laden\./);
        await expect(page.getByRole('alert').locator('[lang="en"]')).toHaveText(/The app cannot load\./);
    });
});

test('the page for a browser too old for the app ends below its last line', async ({ page }) => {
    await openInOldBrowser(page);

    const empty = await page.evaluate(() => {
        const footer = document.querySelector('footer').getBoundingClientRect();

        return document.documentElement.scrollHeight - footer.bottom - window.scrollY;
    });

    expect(Math.abs(empty)).toBeLessThan(1);
});

test('the heading and the text for a browser too old for the app are as high as their lines', async ({ page }) => {
    await openInOldBrowser(page);

    const empty = await page.locator('h1, h1 + p').evaluateAll((elements) => elements.map((element) => {
        const lines = document.createRange();
        lines.selectNodeContents(element);

        return element.getBoundingClientRect().height - lines.getBoundingClientRect().height;
    }));

    expect(empty).toHaveLength(2);
    // The room above and below the letters of a line.
    expect(Math.max(...empty)).toBeLessThan(12);
});

test('an association without a logo has none on the page for a browser too old for the app', async ({ page }) => {
    await openInOldBrowser(page, { logoUrl: null });

    await expect(page.locator('img')).toHaveCount(0);
});

test('the logo stands above the name, and the icon for copying beside its text', async ({ page }) => {
    await openInOldBrowser(page);
    const logo = await page.locator('.brand-block img').boundingBox();
    const name = await page.locator('.brand-kind').boundingBox();
    const icon = await page.locator('.copy-address svg').boundingBox();
    const text = await page.locator('.copy-hint span').boundingBox();

    expect(logo.y + logo.height).toBeLessThanOrEqual(name.y);
    expect(icon.x + icon.width).toBeLessThanOrEqual(text.x);
    expect(Math.abs(icon.y + icon.height / 2 - text.y - text.height / 2)).toBeLessThan(4);
});
