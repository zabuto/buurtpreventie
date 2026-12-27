import { expectGoodAppearance } from '../../support/appearance.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const EVERYTHING = {
    ...CONFIG,
    emergencyText: [{ language: 'nl', text: 'Is er gevaar, of zie je een misdrijf of iets verdachts? Bel 112.\n\nGeen spoed, wel de politie nodig? Bel 0900-8844.' }],
    contactLinks: [
        { name: 'WhatsApp-groep van de buurt', link: 'https://example.org/groep', explanation: 'Deel hier wat je in de buurt ziet.' },
        { name: 'Online melden', link: 'https://example.org/melden', explanation: 'Iets kapot of vies op straat? Meld het hier.' },
        { name: 'Gemeente bellen', link: '14 0123', explanation: null },
    ],
    contact: { name: 'Sanne Visser', email: 'sanne@example.org', phone: '06 1234 5678' },
    version: 'v4.0.0',
};

for (const [state, answers] of [
    ['with rows and a coordinator', {}],
    ['without rows and with only an address of the coordinator', {
        'GET /config': { ...EVERYTHING, contactLinks: [], contact: { name: 'Sanne Visser', email: 'sanne@example.org', phone: null } },
    }],
    ['without rows and without a coordinator', { 'GET /config': { ...EVERYTHING, contactLinks: [], contact: CONFIG.contact } }],
    ['in English', { 'GET /me': { ...MARY, language: 'en' } }],
    ['without the settings', { 'GET /config': [500, {}] }],
    ['without a connection', { 'GET /config': 'no connection', 'GET /me': 'no connection' }],
]) {
    test(`Spoed en contact ${state}`, async ({ page }) => {
        await mockApi(page, { ...startAnswers(), 'GET /config': EVERYTHING, ...answers });
        await page.goto('/app/#/help');
        await expect(page.locator('a[href="tel:112"]')).toBeVisible();

        await expectGoodAppearance(page);
    });
}
