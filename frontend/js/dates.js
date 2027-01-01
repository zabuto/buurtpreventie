import { language, t } from './i18n.js';

// Rounds are walked in the Netherlands, whatever the time zone of the phone.
const ZONE = 'Europe/Amsterdam';

const MINUTE = 60 * 1000;

const FORMATS = {
    /** Do 19 november, 20:00 */
    card: { weekday: 'short', month: 'long' },
    /** Ma 16 nov, 20:00 */
    short: { weekday: 'short', month: 'short' },
    /** maandag 16 november, 20:00 */
    sentence: { weekday: 'long', month: 'long' },
};

function partsOf(date, options) {
    const parts = new Intl.DateTimeFormat(language() === 'en' ? 'en-GB' : 'nl-NL', { timeZone: ZONE, hourCycle: 'h23', ...options }).formatToParts(date);

    return Object.fromEntries(parts.map(({ type, value }) => [type, value.replace('.', '')]));
}

/** The moment of a round in one of the FORMATS; in a sentence a Dutch day starts with a small letter. */
export function formatMoment(startsAt, format) {
    const { weekday, day, month, hour, minute } = partsOf(new Date(startsAt), {
        ...FORMATS[format],
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
    const start = format === 'sentence' ? weekday : weekday.charAt(0).toUpperCase() + weekday.slice(1);

    return `${start} ${day} ${month}, ${hour}:${minute}`;
}

/** "20:00" */
export function formatTime(moment) {
    const { hour, minute } = partsOf(new Date(moment), { hour: '2-digit', minute: '2-digit' });

    return `${hour}:${minute}`;
}

/** The time a number of seconds from this moment, rounded up to a whole minute, so it is never too early: "10:42". */
export function timeAfter(seconds) {
    return formatTime(Math.ceil((Date.now() + seconds * 1000) / MINUTE) * MINUTE);
}

/** "14 February 2027" */
export function formatDate(moment) {
    const { day, month, year } = partsOf(new Date(moment), { day: 'numeric', month: 'long', year: 'numeric' });

    return `${day} ${month} ${year}`;
}

/** "Thursday 19 November" */
export function formatDay(moment) {
    const { weekday, day, month } = partsOf(new Date(moment), { weekday: 'long', day: 'numeric', month: 'long' });

    return `${weekday} ${day} ${month}`;
}

/** When something happened before `now`: "Today, 09:12", "12 November, 18:02", or with the year in another one. */
export function formatPast(moment, now) {
    const time = formatTime(moment);
    if (isSameDay(moment, now)) {
        return t('activity.today', { time });
    }
    const { day, month, year } = partsOf(new Date(moment), { day: 'numeric', month: 'long', year: 'numeric' });
    const isThisYear = year === partsOf(new Date(now), { year: 'numeric' }).year;

    return `${day} ${month}${isThisYear ? '' : ` ${year}`}, ${time}`;
}

/** The day of a moment, as a date field holds it: "2027-02-14". */
export function dayOf(moment) {
    const { year, month, day } = partsOf(new Date(moment), { year: 'numeric', month: '2-digit', day: '2-digit' });

    return `${year}-${month}-${day}`;
}

/** The day a number of days after another; not every day has 24 hours, so this counts on the calendar. */
export function daysAfter(day, days) {
    const date = new Date(`${day}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);

    return date.toISOString().slice(0, 10);
}

/** The moment a day starts, as the API takes it: "2027-02-14T00:00:00+01:00". */
export function startOf(day) {
    const inSummer = `${day}T00:00:00+02:00`;

    return dayOf(inSummer) === day ? inSummer : `${day}T00:00:00+01:00`;
}

export function isSameDay(moment, other) {
    return dayOf(moment) === dayOf(other);
}

export function greeting(name, now) {
    const hour = Number(partsOf(now, { hour: '2-digit', minute: '2-digit' }).hour);
    if (hour < 6) {
        return t('greeting.night', { name });
    }
    if (hour < 12) {
        return t('greeting.morning', { name });
    }

    return t(hour < 18 ? 'greeting.afternoon' : 'greeting.evening', { name });
}
