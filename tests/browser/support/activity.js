/** A line of GET /me/activity; the start of the round and the changes are those of the API. */
export function entry(action, { occurredAt = '2026-11-12T18:02:00+01:00', roundStartsAt = null, changes = {} } = {}) {
    const subjectType = roundStartsAt ? 'round' : action.split('.')[0];

    return { occurredAt, action, subjectType, subjectId: null, roundStartsAt, channel: 'web', changes };
}

export const NEXT_ROUND = '2026-11-19T20:00:00+01:00';

/** A new value per field, as the changes of an entry hold it. */
export function changedTo(values) {
    return Object.fromEntries(Object.entries(values).map(([field, value]) => [field, { old: null, new: value }]));
}

/** The five lines of the approved image, on Monday 16 November 2026. */
export const AS_IN_THE_DESIGN = [
    entry('participation.signed_up', { occurredAt: '2026-11-16T09:12:00+01:00', roundStartsAt: NEXT_ROUND }),
    entry('account.logged_in', { occurredAt: '2026-11-16T09:10:00+01:00', changes: changedTo({ method: 'code' }) }),
    entry('member.contact_details_changed', { changes: changedTo({ phone: null }) }),
    entry('comment.added', { occurredAt: '2026-11-10T19:30:00+01:00', roundStartsAt: '2026-11-12T20:00:00+01:00' }),
    entry('report.submitted', { occurredAt: '2026-11-09T21:12:00+01:00', roundStartsAt: '2026-11-09T20:00:00+01:00' }),
];
