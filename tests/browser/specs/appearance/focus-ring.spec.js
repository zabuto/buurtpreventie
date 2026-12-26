import { CONFIG, expect, mockApi, tabTo, test } from '../../support/test.js';
import { gap, MONDAY_EVENING, startAnswers } from '../../support/rounds.js';

const OPEN = gap('2026-11-16T19:00:00Z', ['Joost']);

/** An accent close to the text colour in both modes, so a ring in it fades on the notice, which has the text colour. */
const STRONG_ACCENT = { ...CONFIG, accentColor: '#1e3a8a', accentDarkColor: '#dbe5ff' };

/** The contrast between the ring of the element with the focus and what the ring is drawn on, by the WCAG formula. */
function ringContrast(button) {
    return button.evaluate((element) => {
        const luminance = (color) => {
            const [red, green, blue] = color.match(/[\d.]+/g).slice(0, 3).map((channel) => {
                const value = Number(channel) / 255;

                return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
            });

            return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
        };
        const ring = luminance(getComputedStyle(element).outlineColor);
        const background = luminance(getComputedStyle(element.closest('.notice')).backgroundColor);

        return (Math.max(ring, background) + 0.05) / (Math.min(ring, background) + 0.05);
    });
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
