import { CONFIG, expect, expectAccessible, expectReflow, mockApi, test } from '../../support/test.js';
import { startAnswers } from '../../support/rounds.js';

const LOGO = '/api/v1/media/brand/logo-512-0123456789abcdef.png';
const VISITOR = { 'GET /me': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] };

/** The app of an association with a logo of `width` by `height` pixels, and the box the logo has on the screen. */
async function openWithLogo(page, [width, height], answers) {
    await mockApi(page, { 'GET /config': { ...CONFIG, logoUrl: LOGO }, ...answers });
    await page.route(`**${LOGO}`, (route) => route.fulfill({
        contentType: 'image/svg+xml',
        body: `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><path fill="green" d="M0 0h${width}v${height}H0z"/></svg>`,
    }));
    await page.goto('/app/');
    await expect(page.locator('h1')).toBeVisible();
    const logo = page.locator('.logo');
    await expect.poll(() => logo.evaluate((image) => image.naturalWidth)).toBe(width);

    return logo.boundingBox();
}

for (const [shape, size, onLogin, inTopBar, inNarrowTopBar] of [
    ['square', [512, 512], 52, 32, 32],
    ['wide', [510, 170], 156, 96, 70],
    ['very wide', [512, 64], 220, 96, 70],
    ['tall', [170, 510], 52, 32, 32],
]) {
    test(`a ${shape} logo has a readable size on the login page`, async ({ page }) => {
        const box = await openWithLogo(page, size, VISITOR);

        expect(Math.round(box.width)).toBe(onLogin);
        expect(Math.round(box.height)).toBe(52);
        await expectAccessible(page);
        await expectReflow(page);
    });

    test(`a ${shape} logo leaves room for the name beside it in the top bar`, async ({ page }) => {
        const box = await openWithLogo(page, size, startAnswers());

        expect(Math.round(box.width)).toBe(page.viewportSize().width < 360 ? inNarrowTopBar : inTopBar);
        expect(Math.round(box.height)).toBe(32);
        const name = await page.locator('.brand-kind').boundingBox();
        expect(name.x).toBeGreaterThan(box.x + box.width);
        await expectAccessible(page);
        await expectReflow(page);
    });
}

// Most logos are made for white paper, and a dark one with a clear background would vanish on a dark page.
for (const [place, answers] of [['on the login page', VISITOR], ['in the top bar', startAnswers()]]) {
    test(`the logo stands on a white plate in dark mode only, ${place}`, async ({ page }) => {
        await openWithLogo(page, [512, 512], answers);
        const isDark = await page.evaluate(() => matchMedia('(prefers-color-scheme: dark)').matches);

        const logo = page.locator('.logo');

        await expect(logo).toHaveCSS('background-color', isDark ? 'rgb(255, 255, 255)' : 'rgba(0, 0, 0, 0)');
        await expect(logo).toHaveCSS('box-shadow', isDark ? /^rgb\(255, 255, 255\) 0px 0px 0px [\d.]+px$/ : 'none');
    });
}
