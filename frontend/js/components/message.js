import { html } from '../../vendor/lit-core.min.js';
import { NoConnection } from '../api.js';
import { t } from '../i18n.js';
import { icon } from './icons.js';

/** A failure in a form, above or below its fields; `id` is what aria-describedby of those fields names. */
export function errorMessage(id, text) {
    return html`<p class="message message-error" id=${id} role="alert">${icon('alert')}<span>${text}</span></p>`;
}

/** What is wrong with one field, below it; `id` is what aria-describedby of the field names. */
export function fieldError(id, text) {
    return html`<p class="field-error" id=${id}>${icon('alert')}<span>${text}</span></p>`;
}

/** Something to know before filling in a form. */
export function infoMessage(text) {
    return html`<p class="message" role="status">${icon('clock')}<span>${text}</span></p>`;
}

/** What to tell when a form could not be sent; the form keeps what was filled in. */
export function failureText(error) {
    return t(error instanceof NoConnection ? 'failure.no_connection' : 'failure.app');
}
