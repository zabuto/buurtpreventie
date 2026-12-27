/** The number for emergencies. */
export const EMERGENCY_NUMBER = '112';

// Numbers of four digits after 0900, or of seven; 14 comes with an area code, and a longer number that starts like one of
// these is another number. \u00a0 and \u2011 are the space and the hyphen that keep a number on one line.
const NUMBERS = /0900[ \u00a0\u2011-]?(?:\d{3}[ \u00a0\u2011-]?)?\d{4}(?!\d)|(?:112|14[ \u00a0]?0[1-9]\d{1,2})(?![ \u00a0\u2011-]?\d)/g;

/** What before a number makes it the end of a longer one. A lookbehind would say this too, but Safari 15 stops on it. */
const START_OF_LONGER_NUMBER = /\d[ \u00a0\u2011-]?$|[a-z+/]$/i;

/**
 * The numbers in a text that may become a button: 112, 0900 numbers and 14 with an area code, as they are written and
 * each once. Any other number stays text, so nobody calls a date, a house number or a person by accident.
 */
export function phoneNumbersIn(text) {
    const found = [...text.matchAll(NUMBERS)]
        .filter((match) => !START_OF_LONGER_NUMBER.test(text.slice(0, match.index)))
        .map(([number]) => number);

    return found.filter((number, index) => found.findIndex((other) => callAddress(other) === callAddress(number)) === index);
}

/** A country code with the "(0)" that is only for calls within the country, as in "+31 (0)6". */
const NATIONAL_ZERO = /^((?:\+|00)[\d\s-]+)\(0\)/;

/** The address that calls a number: its digits, with a plus only in front. */
export function callAddress(number) {
    return `tel:${number.replace(NATIONAL_ZERO, '$1').replace(/(?!^\+)\D/g, '')}`;
}
