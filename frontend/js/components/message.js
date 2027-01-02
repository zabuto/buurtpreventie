import { html, nothing } from '../../vendor/lit-core.min.js';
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

/**
 * Moves the focus to a field that got an error. A screen reader reads the error with the field once it gets the focus.
 * After Enter in that field it has the focus already, and focus() alone would leave the error unread.
 */
export function focusOnError(field) {
    if (field === document.activeElement) {
        field.blur();
    }
    field.focus();
}

/**
 * Shows the `errors` of a form at the fields with those ids, and moves the focus to the first of them. Somebody who left
 * the page before the answer came sees no fields, so the app tells the errors as a "problem".
 */
export async function showFieldErrors(form, errors) {
    if (!form.isConnected) {
        form.send('problem', { text: Object.values(errors).join(' ') });
        return;
    }
    form.fieldErrors = errors;
    await form.updateComplete;
    const first = Array.from(form.querySelectorAll('input')).find(({ id }) => errors[id]);
    if (first) {
        focusOnError(first);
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

/**
 * Tells what came of a wait or a try that leaves the focus where it is. A screen reader reads only a change in an area it
 * knows, so it is there without content too.
 */
export function statusArea(content) {
    return html`<div class="status-area" role="status">${content}</div>`;
}

/** "Try again" sends the event "retry"; when that fails too, `screen.hasFailedAgain` tells, as the page stays the same. */
export function retryButton(screen) {
    return html`
        ${statusArea(screen.hasFailedAgain ? html`<p>${t('failure.again')}</p>` : nothing)}
        <button class="button" type="button" @click=${() => screen.send('retry')}>${t('action.retry')}</button>
    `;
}

/** What to tell when a form could not be sent; the form keeps what was filled in. */
export function failureText(error) {
    return t(error instanceof NoConnection ? 'failure.no_connection' : 'failure.app');
}
