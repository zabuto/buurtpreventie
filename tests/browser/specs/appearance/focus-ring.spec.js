import { contrast } from '../../support/contrast.js';
import { CONFIG, expect, mockApi, tabTo, test } from '../../support/test.js';
import { gap, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';

const OPEN = gap('2026-11-16T19:00:00Z', ['Joost']);

/** An accent close to the text colour in both modes, so a ring in it fades on the notice, which has the text colour. */
const STRONG_ACCENT = { ...CONFIG, accentColor: '#1e3a8a', accentDarkColor: '#dbe5ff' };

/** The contrast between the ring of the element with the focus and what the ring is drawn on. */
async function ringContrast(button) {
    const [ring, background] = await button.evaluate((element) => [
        getComputedStyle(element).outlineColor,
        getComputedStyle(element.closest('.notice')).backgroundColor,
    ]);

    return contrast(ring, background);
}

test('the focus ring stands out on the notice, whatever the accent of the association', async ({ page }) => {
    await page.clock.setFixedTime(MONDAY_EVENING);
    await mockApi(page, { ...startAnswers({ gaps: [OPEN] }), 'GET /config': STRONG_ACCENT, [`PUT /rounds/${OPEN.id}/walkers/me`]: [204] });
    await page.goto('/app/');
    await page.getByRole('button', { name: /Ik loop mee/ }).click();
    const undo = page.getByRole('button', { name: 'Ongedaan maken' });
    await expect(undo).toBeVisible();

    await tabTo(page, undo);

    await expect(undo).toHaveCSS('outline-style', 'solid');
    expect(await ringContrast(undo)).toBeGreaterThanOrEqual(3);
});

// The API asks 3:1 of an accent on the page and on a card. The greys lie on either side of 3:1 on the darker and the
// lighter surfaces, worked out by hand with the WCAG formula.
for (const [colorScheme, setting, strong, tooWeak] of [
    ['light', 'accentColor', ['#8a8a8a', 'rgb(138, 138, 138)'], '#8f8f8f'],
    ['dark', 'accentDarkColor', ['#737373', 'rgb(115, 115, 115)'], '#727272'],
]) {
    const openSegments = async (page, color) => {
        await page.emulateMedia({ colorScheme });
        await mockApi(page, { ...startAnswers(), 'GET /config': { ...CONFIG, [setting]: color } });
        await page.goto('/app/#/account/install-app');
        const chosen = page.getByRole('radio', { name: 'iPhone' });
        await chosen.focus();

        return page.locator('.segments input:focus + label');
    };

    test(`the focus ring keeps an own accent that stands out on every surface in ${colorScheme} mode`, async ({ page }) => {
        const segment = await openSegments(page, strong[0]);

        await expect(segment).toHaveCSS('outline-color', strong[1]);
    });

    test(`the focus ring stands out on a surface where an own accent does not in ${colorScheme} mode`, async ({ page }) => {
        const segment = await openSegments(page, tooWeak);

        const [ring, background] = await segment.evaluate((element) => [
            getComputedStyle(element).outlineColor,
            getComputedStyle(element.closest('.segments')).backgroundColor,
        ]);
        expect(contrast(ring, background)).toBeGreaterThanOrEqual(3);
    });
}
