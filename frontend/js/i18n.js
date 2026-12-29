import { inTime, NoConnection } from './api.js';

/** The texts fetched so far, by language: a language that was on the screen returns without a connection. */
const textsByLanguage = {};
let locale = 'nl';

/** The language of the phone when that is Dutch, and otherwise English. */
export function deviceLanguage() {
    return /^nl\b/i.test(navigator.language) ? 'nl' : 'en';
}

async function fetchTexts(language, signal) {
    try {
        return await fetch(`i18n/${language}.json`, { signal });
    } catch (error) {
        throw new NoConnection(error.message);
    }
}

/**
 * Fetches the texts of a language, 'nl' or 'en'; the screen keeps its language until `speak()`.
 *
 * @throws {Error|NoConnection}
 */
export async function loadTexts(language) {
    if (textsByLanguage[language]) {
        return;
    }
    textsByLanguage[language] = await inTime(async (signal) => {
        const response = await fetchTexts(language, signal);
        if (!response.ok) {
            throw new Error(`The texts answered ${response.status}.`);
        }

        return response.json();
    });
}

/** Switches to a language that `loadTexts()` fetched, and names it on the page for screen readers and hyphenation. */
export function speak(language) {
    locale = language;
    document.documentElement.lang = language;
}

export function hasTexts() {
    return locale in textsByLanguage;
}

export function language() {
    return locale;
}

/** "Anna, Fatima and Peter" */
export function listOf(words) {
    return words.length > 1 ? `${words.slice(0, -1).join(', ')} ${t('names.and')} ${words[words.length - 1]}` : words.join('');
}

/** The text of a key with its {parameters} filled in. A count picks the key ending in .one or .other. */
export function t(key, parameters = {}) {
    const texts = textsByLanguage[locale];
    const text = texts[key] || texts[`${key}.${parameters.count === 1 ? 'one' : 'other'}`] || key;

    return text.replace(/\{(\w+)\}/g, (placeholder, name) => (name in parameters ? parameters[name] : placeholder));
}
