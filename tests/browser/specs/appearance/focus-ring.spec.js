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
