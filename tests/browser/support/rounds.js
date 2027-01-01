/** Mary Vermeer, as GET /me answers for a walker. */
export const MARY = {
    id: '0193a000-0000-7000-8000-000000000001',
    email: 'mary@example.org',
    name: 'Mary Vermeer',
    displayName: 'Mary',
    phone: null,
    address: null,
    roles: ['walker'],
    consentContactShare: false,
    notifyOpenRounds: true,
    language: 'nl',
    certified: false,
    mcpAllowed: false,
    recentlyAuthenticated: false,
};

/** Monday 16 November 2026, 19:00 in the Netherlands, an hour before the round of that evening. */
export const MONDAY_EVENING = '2026-11-16T18:00:00Z';

let number = 0;

/** A round as the lists of the API give it; `startsAt` is in UTC. */
export function round(startsAt, walkers, more = {}) {
    number += 1;

    return {
        id: `0193a000-0000-7000-8000-${String(number).padStart(12, '0')}`,
        startsAt,
        daypart: 'evening',
        status: walkers.length < 2 ? 'seeking_buddy' : 'staffed',
        walkerCount: walkers.length,
        minimumWalkers: 2,
        maximumWalkers: 7,
        openSpots: 7 - walkers.length,
        meetingPoint: null,
        walkers,
        ...more,
    };
}

export function gap(startsAt, walkers, more = {}) {
    return round(startsAt, walkers, { walkersNeeded: 1, signedUp: false, ...more });
}

/**
 * The answers behind Start, whose four lists are `current`, `upcoming`, `toReport` and `gaps`, and behind an empty
 * Integrations and My activity.
 */
export function startAnswers({ current = [], upcoming = [], toReport = [], gaps = [], me = MARY } = {}) {
    const views = { all: current, upcoming, to_report: toReport };

    return {
        'GET /me': me,
        'GET /me/rounds': (request) => ({ rounds: views[new URL(request.url()).searchParams.get('view')] }),
        'GET /staffing-gaps': { gaps },
        'GET /me/tokens': { tokens: [] },
        'GET /me/activity': { entries: [], nextPage: null },
    };
}
