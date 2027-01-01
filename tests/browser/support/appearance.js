import { expect, expectAccessible, expectReflow, tabKey } from './test.js';

/** The name of the element with the focus when a bar or the edge of the screen covers its top or bottom, otherwise null. */
function nameOfCoveredFocus() {
    const focused = document.activeElement;
    if (!focused.closest('main')) {
        return null;
    }
    const box = focused.getBoundingClientRect();
    const middle = box.left + box.width / 2;
    const justInside = 6;
    const isInSight = (height) => {
        const found = document.elementFromPoint(middle, height);

        return found !== null && (focused.contains(found) || found.contains(focused));
    };
    if (isInSight(box.top + justInside) && isInSight(box.bottom - justInside)) {
        return null;
    }

    return focused.textContent.trim().replace(/\s+/g, ' ') || focused.id;
}

/** WCAG 2.4.11: who walks through the page with Tab, forward and back, always sees where the focus is. */
async function expectFocusInView(page) {
    const count = await page.locator('a, button, input').count();
    for (const key of ['Tab', 'Shift+Tab']) {
        for (let presses = 0; presses < count; presses++) {
            await page.keyboard.press(tabKey(page, key));
            await expect.poll(() => page.evaluate(nameOfCoveredFocus), `the element with the focus after ${key} is covered`).toBeNull();
        }
    }
}

async function expectNoMotion(page) {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const moving = await page.locator('body *').evaluateAll((elements) => elements
        .filter((element) => {
            const style = getComputedStyle(element);

            return /[1-9]/.test(style.transitionDuration) || /[1-9]/.test(style.animationDuration);
        })
        .map((element) => `${element.tagName} ${element.className}`));
    await page.emulateMedia({ reducedMotion: 'no-preference' });

    expect(moving, 'motion with prefers-reduced-motion').toEqual([]);
}

function waitForMotion(page) {
    return page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
}

/** Everything that holds for every state of every screen. */
export async function expectGoodAppearance(page) {
    await waitForMotion(page);
    await expectAccessible(page);
    await expectNoMotion(page);
    // Allowing motion starts every animation from its beginning, and a bar that slides in moves what has the focus.
    await waitForMotion(page);
    await expectFocusInView(page);
    await expectReflow(page);
}
