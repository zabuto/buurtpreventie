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

/** Shows the `errors` of a form at the fields with those ids, and moves the focus to the first of them. */
export async function showFieldErrors(form, errors) {
    form.fieldErrors = errors;
    await form.updateComplete;
    const first = Array.from(form.querySelectorAll('input')).find(({ id }) => errors[id]);
    if (first) {
        first.focus();
    }
}

/** For somebody who cannot open SOS and contact. The number is text: only that page has a button for it. */
export function helpWithoutPage() {
    return html`
        <p>${t('signed_out.help')}</p>
        <p>${t('signed_out.emergency')} <strong>112</strong>.</p>
    `;
}

/** Something to know before filling in a form. */
export function infoMessage(text) {
    return html`<p class="message lead" role="status">${icon('clock')}<span>${text}</span></p>`;
}

/** What to tell when a form could not be sent; the form keeps what was filled in. */
export function failureText(error) {
    return t(error instanceof NoConnection ? 'failure.no_connection' : 'failure.app');
}
