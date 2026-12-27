/** An integration as GET /me/tokens lists it. */
export function integration(number, more = {}) {
    return {
        id: `0193b000-0000-7000-8000-${String(number).padStart(12, '0')}`,
        name: 'Claude on tablet',
        scopes: ['read'],
        createdAt: '2026-10-05T20:15:00+02:00',
        expiresAt: '2027-01-03T00:00:00+01:00',
        lastUsedAt: '2026-11-15T09:30:00+01:00',
        ...more,
    };
}

/** As POST /me/tokens answers, which is the only answer with the secret. */
export const SECRET = `bpt_${'4f9c2e7a1b8d6f3e'.repeat(4)}`;
export const CREATED = [201, { id: '0193b000-0000-7000-8000-000000000099', token: SECRET }];
