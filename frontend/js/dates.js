import { language, t } from './i18n.js';

// Rounds are walked in the Netherlands, whatever the time zone of the phone.
const ZONE = 'Europe/Amsterdam';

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

/** The time a number of seconds from this moment: "10:42". */
export function timeAfter(seconds) {
    return formatTime(Date.now() + seconds * 1000);
}

export function isSameDay(startsAt, now) {
    const day = (date) => Object.values(partsOf(date, { year: 'numeric', month: 'numeric', day: 'numeric' })).join();

    return day(new Date(startsAt)) === day(now);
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
