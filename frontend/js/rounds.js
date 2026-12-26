const MINUTE = 60 * 1000;

// Walkers gather a quarter of an hour ahead. A round has no end, and four hours is far longer than one takes.
const BEFORE_START = 15 * MINUTE;
const AFTER_START = 4 * 60 * MINUTE;

const inApi = (time) => new Date(time).toISOString().replace(/\.\d+Z$/, 'Z');

/** The `from` and `to` of the rounds that may be under way at a moment. */
export function periodUnderWay(now) {
    return { from: inApi(now.getTime() - AFTER_START), to: inApi(now.getTime() + BEFORE_START) };
}

/** Whether a round of the walker is on: from the gathering at its meeting point until its report. */
export function isUnderWay(round, now) {
    const sinceStart = now.getTime() - Date.parse(round.startsAt);

    return round.status !== 'cancelled' && !round.reported && sinceStart >= -BEFORE_START && sinceStart < AFTER_START;
}

export function hasStarted(round, now) {
    return Date.parse(round.startsAt) <= now.getTime();
}
