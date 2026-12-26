import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const TEXT = { light: 'rgb(22, 25, 29)', dark: 'rgb(232, 234, 237)' };

/** The circle with the initials in the top bar, for an association with these colours. */
async function openWithColors(page, colorScheme, colors) {
    await page.emulateMedia({ colorScheme });
    await mockApi(page, {
        'GET /config': { ...CONFIG, ...colors },
        'GET /me': { displayName: 'Mary V.', roles: [] },
    });
    await page.goto('/app/#/unknown');

    return page.getByRole('link', { name: 'Mijn account, MV' });
}

for (const [colorScheme, accent, tint, strength] of [
    ['light', 'rgb(30, 58, 138)', 'rgb(29, 78, 216)', '0.1'],
    ['dark', 'rgb(219, 229, 255)', 'rgb(147, 180, 252)', '0.2'],
]) {
    test(`the initials have the accent on a tint of the primary colour in ${colorScheme} mode`, async ({ page }) => {
        const initials = await openWithColors(page, colorScheme, {});

        await expect(initials).toHaveCSS('color', accent);
        const circle = await initials.evaluate((element) => {
            const { backgroundColor, opacity } = getComputedStyle(element, '::before');

            return { backgroundColor, opacity };
        });
        expect(circle).toEqual({ backgroundColor: tint, opacity: strength });
    });
}

// The API asks 3:1 of an accent, enough for a focus ring, while text needs 4.5:1 on the tint. The greys lie on either
// side of that limit, worked out by hand with the WCAG formula.
for (const [colorScheme, setting, readable, tooWeak] of [
    ['light', 'accentColor', ['#6b6b6b', 'rgb(107, 107, 107)'], '#6c6c6c'],
    ['dark', 'accentDarkColor', ['#a8a8a8', 'rgb(168, 168, 168)'], '#a7a7a7'],
]) {
    test(`the initials keep an own accent that is just readable in ${colorScheme} mode`, async ({ page }) => {
        const initials = await openWithColors(page, colorScheme, { [setting]: readable[0] });

        await expect(initials).toHaveCSS('color', readable[1]);
    });

    test(`the initials take the text colour when an own accent is too weak in ${colorScheme} mode`, async ({ page }) => {
        const initials = await openWithColors(page, colorScheme, { [setting]: tooWeak });

        await expect(initials).toHaveCSS('color', TEXT[colorScheme]);
    });
}
